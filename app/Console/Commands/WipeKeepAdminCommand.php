<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WipeKeepAdminCommand extends Command
{
    protected $signature = 'tcb:wipe-demo
                            {--force : Run without confirmation}
                            {--fresh : Drop all tables and re-migrate before seeding production admin}
                            {--admin-email=admin@eyasin.com : Admin email to keep / recreate}';

    protected $description = 'Remove all demo/business data and keep only roles + admin login';

    /** @var list<string> */
    protected array $businessTables = [
        'wastage_evidences',
        'wastage_items',
        'wastages',
        'shipment_photos',
        'shipment_expenses',
        'shipment_workers',
        'shipment_items',
        'shipments',
        'daily_expenses',
        'sale_workers',
        'sale_items',
        'sales',
        'inventory_lots',
        'stock_transfer_items',
        'stock_transfers',
        'stock_adjustment_items',
        'stock_adjustments',
        'inventory_transactions',
        'location_inventories',
        'location_product_prices',
        'price_histories',
        'worker_attendances',
        'workers',
        'vehicles',
        'drivers',
        'products',
        'product_brands',
        'product_categories',
        'product_units',
        'locations',
        'activity_logs',
        'sessions',
        'password_reset_tokens',
        'jobs',
        'job_batches',
        'failed_jobs',
        'cache',
        'cache_locks',
    ];

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This will delete ALL business/demo data. Continue?')) {
            $this->warn('Cancelled.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--force' => true]);
            $this->call('db:seed', [
                '--class' => ProductionSeeder::class,
                '--force' => true,
            ]);

            $this->ensureAdminEmail($this->option('admin-email'));
            $this->info('Database rebuilt. Only admin login remains.');
            $this->line('Login: '.$this->option('admin-email').' / 12345678');

            return self::SUCCESS;
        }

        $adminEmail = (string) $this->option('admin-email');
        $admin = User::query()->where('email', $adminEmail)->first();

        Schema::disableForeignKeyConstraints();

        foreach ($this->businessTables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }

        if (Schema::hasTable('settings')) {
            DB::table('settings')->delete();
        }

        if (Schema::hasTable('users')) {
            User::query()
                ->when($admin, fn ($q) => $q->where('id', '!=', $admin->id))
                ->when(! $admin, fn ($q) => $q)
                ->delete();
        }

        Schema::enableForeignKeyConstraints();

        $this->call('db:seed', [
            '--class' => ProductionSeeder::class,
            '--force' => true,
        ]);

        $this->ensureAdminEmail($adminEmail);

        $this->info('Demo data wiped. Only admin login remains.');
        $this->line('Login: '.$adminEmail.' / 12345678');

        return self::SUCCESS;
    }

    protected function ensureAdminEmail(string $email): void
    {
        if ($email === 'admin@eyasin.com') {
            return;
        }

        $admin = User::query()->where('email', 'admin@eyasin.com')->first();
        if ($admin && ! User::query()->where('email', $email)->exists()) {
            $admin->update(['email' => $email]);
        } elseif ($admin) {
            $admin->delete();
        }
    }
}
