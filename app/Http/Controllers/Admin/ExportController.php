<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Beneficiary;
use App\Models\InterestSubmission;
use App\Models\Registration;
use App\Policies\RegistrationPolicy;
use App\Services\CsvExport;
use App\Services\Phone;
use App\Services\ReportService;
use Illuminate\Http\Request;

/**
 * CSV exports. Each requires its own permission (checked here, server side) and is audited.
 */
class ExportController extends Controller
{
    public function registrations(Request $request)
    {
        abort_unless($request->user()->can('registrations.export'), 403);
        $filters = (array) $request->query('filters', []);
        $query = RegistrationPolicy::scopeQuery(Registration::query(), $request->user())
            ->with(['beneficiary.neighborhood', 'beneficiary.ageGroup', 'registrable', 'answers'])
            ->orderBy('id');
        $statuses = array_filter((array) data_get($filters, 'status.values', []));
        if ($statuses) {
            $query->whereIn('status', array_intersect($statuses, array_column(RegistrationStatus::cases(), 'value')));
        }
        if ($offering = data_get($filters, 'offering.value')) {
            [$type, $id] = explode(':', $offering) + [null, null];
            $query->where('registrable_type', $type)->where('registrable_id', (int) $id);
        }
        $tz = config('wisal.display_timezone');
        $rows = (function () use ($query, $tz) {
            foreach ($query->lazy(200) as $r) {
                yield [
                    $r->reference, $r->offeringTitle('ar'), $r->status->getLabel(), $r->created_at->timezone($tz)->format('Y-m-d H:i'),
                    $r->beneficiary?->full_name, Phone::display($r->beneficiary?->phone), $r->beneficiary?->email,
                    $r->beneficiary?->neighborhood?->label('ar'), $r->beneficiary?->ageGroup?->label('ar'),
                    $r->beneficiary?->guardian_name, Phone::display($r->beneficiary?->guardian_phone),
                    $r->answers->map(fn ($a) => $a->label('ar') . ': ' . $a->displayValue('ar'))->implode(' | '),
                ];
            }
        })();

        return CsvExport::download('registrations-' . now()->format('Ymd-His') . '.csv', [
            'الرقم المرجعي', 'البرنامج/الفعالية', 'الحالة', 'تاريخ الطلب', 'الاسم', 'الجوال', 'البريد', 'الحي', 'الفئة العمرية', 'ولي الأمر', 'جوال ولي الأمر', 'الإجابات',
        ], $rows, 'export.registrations', ['filters' => $filters]);
    }

    public function beneficiaries(Request $request)
    {
        abort_unless($request->user()->can('beneficiaries.export'), 403);
        $rows = (function () {
            foreach (Beneficiary::query()->whereNull('anonymized_at')->with(['neighborhood', 'ageGroup'])->withCount('registrations')->orderBy('id')->lazy(200) as $b) {
                yield [$b->id, $b->full_name, Phone::display($b->phone), $b->email, $b->neighborhood?->label('ar'), $b->ageGroup?->label('ar'), $b->registrations_count, $b->created_at->format('Y-m-d')];
            }
        })();

        return CsvExport::download('beneficiaries-' . now()->format('Ymd-His') . '.csv', ['المعرف', 'الاسم', 'الجوال', 'البريد', 'الحي', 'الفئة العمرية', 'عدد التسجيلات', 'تاريخ الإضافة'], $rows, 'export.beneficiaries');
    }

    public function interests(Request $request)
    {
        abort_unless($request->user()->can('interests.export'), 403);
        $rows = (function () {
            foreach (InterestSubmission::query()->orderBy('id')->lazy(200) as $s) {
                yield [$s->type === 'volunteer' ? 'تطوع' : 'شراكة', $s->name, $s->organization, Phone::display($s->phone), $s->email, $s->message, $s->status->getLabel(), $s->created_at->format('Y-m-d')];
            }
        })();

        return CsvExport::download('interests-' . now()->format('Ymd-His') . '.csv', ['النوع', 'الاسم', 'الجهة', 'الجوال', 'البريد', 'الرسالة', 'الحالة', 'التاريخ'], $rows, 'export.interests');
    }

    public function report(Request $request)
    {
        abort_unless($request->user()->can('reports.export'), 403);
        $report = new ReportService($request->user(), $request->query('from'), $request->query('until'));
        $rows = array_map(fn ($r) => [$r['title'], $r['total'], $r['accepted'], $r['waitlisted'], $r['capacity'] ?? '∞', $r['unique']], $report->byOffering());

        return CsvExport::download('report-' . now()->format('Ymd') . '.csv', ['البرنامج/الفعالية', 'الطلبات', 'المقبولة', 'قائمة الانتظار', 'السعة', 'المستفيدون الفريدون'], $rows, 'export.report', $request->only('from', 'until'));
    }
}
