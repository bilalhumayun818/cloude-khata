<?php

namespace App\Console\Commands;

use Database\Seeders\CoreBusinessDemoDataSeeder;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

class SeedCoreBusinessDemoData extends Command
{
    protected $signature = 'demo:seed-core {business_id? : Existing business ID to receive sample records} {--all : Seed every existing business} {--force : Allow seeding when the app environment is production or live}';

    protected $description = 'Create repeatable core demo records for existing businesses';

    public function handle(CoreBusinessDemoDataSeeder $seeder)
    {
        $businessId = $this->argument('business_id');
        $seedAll = $this->option('all');

        if (($seedAll && ! empty($businessId)) || (! $seedAll && empty($businessId))) {
            $this->error('Provide either a business ID or --all, but not both.');
            $this->line('Usage: demo:seed-core <business_id> OR demo:seed-core --all');

            return self::FAILURE;
        }

        if (in_array(app()->environment(), ['production', 'live'], true) && ! $this->option('force')) {
            $this->error('Refusing to seed demo data in a production/live environment. Pass --force only if this is intentional.');

            return self::FAILURE;
        }

        try {
            $summaries = $seedAll
                ? $seeder->runForAll()
                : [$businessId => $seeder->run($businessId)];
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($seedAll ? 'Core demo records are ready for all businesses.' : 'Core demo records are ready for business #'.$businessId.'.');
        $this->line('Re-running this command reuses the same demo records.');
        foreach ($summaries as $id => $summary) {
            if ($seedAll) {
                $this->line('');
                $this->info('Business #'.$id);
            }
            foreach ($summary as $area => $count) {
                $this->line(sprintf('%-20s %d', str_replace('_', ' ', ucfirst($area)), $count));
            }
        }

        return self::SUCCESS;
    }
}
