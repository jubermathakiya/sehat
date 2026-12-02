<?php

namespace App\Console\Commands;

use App\Models\Central\TenantDatabase;
use App\Services\Tenant\TenantConnectionManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateTenantsCommand extends Command
{
    protected $signature = 'tenants:migrate {--force : Force the operation to run when in production}';

    protected $description = 'Run tenant migrations against every tenant database';

    public function handle(TenantConnectionManager $connections): int
    {
        $databases = TenantDatabase::query()->with('customer')->orderBy('id')->get();

        if ($databases->isEmpty()) {
            $this->info('No tenant databases found.');

            return self::SUCCESS;
        }

        $failed = 0;
        $migrated = 0;
        $skipped = 0;

        foreach ($databases as $database) {
            $label = sprintf(
                '%s (customer #%s%s)',
                $database->db_name,
                $database->customer_id,
                $database->customer?->clinic_name ? ', '.$database->customer->clinic_name : ''
            );

            if ($database->status !== 'ready') {
                $this->warn("Skipping {$label}: status={$database->status}");
                $skipped++;

                continue;
            }

            try {
                $this->info("Migrating {$label}...");

                $connections->configure(
                    $database->db_host,
                    (int) $database->db_port,
                    $database->db_name,
                    $database->db_username,
                    $database->decrypted_password
                );

                $params = [
                    '--database' => 'tenant',
                    '--path' => 'database/migrations/tenant',
                ];

                if ($this->option('force')) {
                    $params['--force'] = true;
                }

                $exitCode = Artisan::call('migrate', $params);
                $output = trim(Artisan::output());

                if ($output !== '') {
                    $this->line($output);
                }

                if ($exitCode !== 0) {
                    throw new \RuntimeException("migrate exited with code {$exitCode}");
                }

                $database->forceFill(['migrated_at' => now()])->save();
                $migrated++;
                $this->info("Done: {$label}");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("Failed {$label}: ".$e->getMessage());
            } finally {
                $connections->disconnect();
            }
        }

        $this->newLine();
        $this->info("Migrated: {$migrated}, skipped: {$skipped}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
