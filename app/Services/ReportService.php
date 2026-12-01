<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\User;
use App\Policies\RegistrationPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Aggregated, scoped reports. Counts registrations and UNIQUE beneficiaries separately.
 */
class ReportService
{
    public function __construct(private User $user, private ?string $from = null, private ?string $until = null) {}

    public function base(): Builder
    {
        $tz = config('wisal.display_timezone');

        return RegistrationPolicy::scopeQuery(Registration::query(), $this->user)
            ->when($this->from, fn ($q) => $q->where('registrations.created_at', '>=', Carbon::parse($this->from, $tz)->startOfDay()->utc()))
            ->when($this->until, fn ($q) => $q->where('registrations.created_at', '<=', Carbon::parse($this->until, $tz)->endOfDay()->utc()));
    }

    public function summary(): array
    {
        $q = $this->base();
        $byStatus = (clone $q)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return [
            'total' => (int) $byStatus->sum(),
            'unique' => (clone $q)->distinct('beneficiary_id')->count('beneficiary_id'),
            'unique_accepted' => (clone $q)->where('status', RegistrationStatus::Accepted->value)->distinct('beneficiary_id')->count('beneficiary_id'),
            'by_status' => collect(RegistrationStatus::cases())->mapWithKeys(fn ($s) => [$s->getLabel() => (int) ($byStatus[$s->value] ?? 0)])->all(),
        ];
    }

    public function byOffering(): array
    {
        $rows = $this->base()
            ->selectRaw("registrable_type, registrable_id, COUNT(*) total, SUM(status = 'accepted') accepted, SUM(status = 'waitlisted') waitlisted, COUNT(DISTINCT beneficiary_id) uniq")
            ->groupBy('registrable_type', 'registrable_id')->orderByDesc('total')->limit(100)->get();
        $models = [];
        foreach ($rows->groupBy('registrable_type') as $type => $group) {
            $class = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($type);
            $models[$type] = $class::withTrashed()->withoutGlobalScopes()->whereIn('id', $group->pluck('registrable_id'))->get()->keyBy('id');
        }

        return $rows->map(function ($r) use ($models) {
            $m = $models[$r->registrable_type][$r->registrable_id] ?? null;

            return [
                'type' => $r->registrable_type,
                'title' => $m?->tr('title', 'ar') ?? '#' . $r->registrable_id,
                'capacity' => $m?->capacity,
                'total' => (int) $r->total,
                'accepted' => (int) $r->accepted,
                'waitlisted' => (int) $r->waitlisted,
                'unique' => (int) $r->uniq,
            ];
        })->all();
    }

    public function byDimension(string $column, string $modelClass): array
    {
        $rows = $this->base()->join('beneficiaries', 'beneficiaries.id', '=', 'registrations.beneficiary_id')
            ->selectRaw("beneficiaries.$column dim, COUNT(*) total, COUNT(DISTINCT registrations.beneficiary_id) uniq")
            ->groupBy("beneficiaries.$column")->orderByDesc('total')->get();
        $labels = $modelClass::query()->withoutGlobalScopes()->whereIn('id', $rows->pluck('dim')->filter())->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'label' => $r->dim ? ($labels[$r->dim]?->label('ar') ?? '#' . $r->dim) : __('admin.reports.unspecified'),
            'total' => (int) $r->total,
            'unique' => (int) $r->uniq,
        ])->all();
    }
}
