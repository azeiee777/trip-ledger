<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Guards deploys against losing data: counts the rows in every table that
 * holds people's records before migrating, and fails if any table has fewer
 * afterwards. Deleted rows are counted too, so a soft delete is not a loss.
 *
 * Prints table names only, never the counts: deploy logs are public.
 */
class CountRows extends Command
{
    protected $signature = 'ledger:counts {--save= : Write the counts to this file} {--compare= : Compare with counts saved earlier}';

    protected $description = 'Check that a deploy did not remove any rows';

    public const TABLES = [
        'users', 'people', 'trips', 'trip_members', 'car_groups', 'trip_stops',
        'categories', 'expenses', 'expense_splits', 'expense_comments', 'personal_expenses', 'settlements', 'trip_audit_log',
    ];

    public function handle(): int
    {
        $counts = collect(self::TABLES)
            ->filter(fn ($table) => Schema::hasTable($table))
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);

        if ($file = $this->option('save')) {
            File::ensureDirectoryExists(dirname($file));
            File::put($file, $counts->toJson());
            $this->components->info('Row counts saved for '.$counts->count().' tables.');

            return self::SUCCESS;
        }

        if ($file = $this->option('compare')) {
            if (! File::exists($file)) {
                $this->components->error('There are no saved counts to compare with.');

                return self::FAILURE;
            }

            $before = collect(json_decode(File::get($file), true) ?: []);
            $lost = $before->filter(fn ($count, $table) => ($counts[$table] ?? 0) < $count)->keys();

            if ($lost->isNotEmpty()) {
                $this->components->error('Rows are missing from: '.$lost->implode(', ').'. Restore the latest backup.');

                return self::FAILURE;
            }

            $this->components->info('Nothing was lost: every table has at least as many rows as before.');

            return self::SUCCESS;
        }

        $this->table(['Table', 'Rows'], $counts->map(fn ($n, $t) => [$t, $n])->values());

        return self::SUCCESS;
    }
}
