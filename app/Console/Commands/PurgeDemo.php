<?php

namespace App\Console\Commands;

use App\Models;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeDemo extends Command
{
    protected $signature = 'wisal:purge-demo {--force}';

    protected $description = 'Permanently delete all records flagged as demo data';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Delete ALL demo records (and their registrations)?')) {
            return self::FAILURE;
        }
        DB::transaction(function () {
            foreach ([Models\Program::class, Models\Event::class] as $class) {
                $ids = $class::withoutGlobalScopes()->where('is_demo', true)->pluck('id');
                $regs = Models\Registration::query()->where('registrable_type', (new $class)->getMorphClass())->whereIn('registrable_id', $ids);
                $benIds = (clone $regs)->pluck('beneficiary_id');
                $regs->delete();
                Models\Beneficiary::withTrashed()->whereIn('id', $benIds)->whereDoesntHave('registrations')->forceDelete();
                $class::withoutGlobalScopes()->whereIn('id', $ids)->forceDelete();
            }
            foreach ([Models\Post::class, Models\Document::class, Models\Faq::class, Models\Neighborhood::class, Models\Category::class] as $class) {
                $q = $class::withoutGlobalScopes()->where('is_demo', true);
                method_exists($class, 'bootSoftDeletes') ? $q->forceDelete() : $q->delete();
            }
            Models\Form::query()->where('name', 'like', 'نموذج تجريبي%')->get()->each(function ($f) {
                if (! $f->versions()->whereHas('registrations')->exists()) {
                    $f->forceDelete();
                }
            });
        });
        $this->info('Demo data removed.');

        return self::SUCCESS;
    }
}
