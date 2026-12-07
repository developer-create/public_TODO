<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncExistingMigrations extends Command
{
    protected $signature = 'migrate:sync-existing {--then-run : Run migrate after syncing existing tables}';

    protected $description = 'Mark pending create-table migrations as run when the table already exists';

    public function handle(): int
    {
        $migrator = app('migrator');
        $paths = array_merge([database_path('migrations')], $migrator->paths());
        $files = $migrator->getMigrationFiles($paths);
        $ran = $migrator->getRepository()->getRan();
        $pending = array_values(array_diff(array_keys($files), $ran));

        if (empty($pending)) {
            $this->info('No pending migrations.');

            return self::SUCCESS;
        }

        $batch = (int) DB::table('migrations')->max('batch') + 1;
        $synced = 0;

        foreach ($pending as $migration) {
            $table = $this->tableNameFromMigration($migration);

            if ($table && $this->tableExists($table)) {
                DB::table('migrations')->insert([
                    'migration' => $migration,
                    'batch' => $batch,
                ]);
                $this->line("Synced: {$migration} (table `{$table}` exists)");
                $synced++;
            }
        }

        $this->info("Synced {$synced} migration(s).");

        if ($this->option('then-run')) {
            $this->newLine();
            $this->info('Running remaining migrations...');
            Artisan::call('migrate', ['--force' => true]);
            $this->output->write(Artisan::output());
        }

        return self::SUCCESS;
    }

    private function tableNameFromMigration(string $migration): ?string
    {
        if (preg_match('/create_(.+)_table$/', $migration, $matches)) {
            return $matches[1];
        }

        if (preg_match('/create_(.+)_tables$/', $migration, $matches)) {
            $base = $matches[1];
            if ($this->tableExists($base)) {
                return $base;
            }
        }

        return null;
    }

    private function tableExists(string $table): bool
    {
        $aliases = [
            'accounts_transactions' => 'accounting_accounts_transactions',
            'accounting_acc_trans_mapping' => 'accounting_acc_trans_mappings',
        ];

        if (Schema::hasTable($table)) {
            return true;
        }

        if (isset($aliases[$table]) && Schema::hasTable($aliases[$table])) {
            return true;
        }

        return false;
    }
}
