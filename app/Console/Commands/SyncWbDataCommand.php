<?php

namespace App\Console\Commands;

use App\Services\WbSyncService;
use Illuminate\Console\Command;

class SyncWbDataCommand extends Command
{
    protected $signature = 'wb:sync
        {entity? : sales|orders|incomes|stocks|all}
        {--from= : dateFrom (Y-m-d)}
        {--to= : dateTo (Y-m-d), not used for stocks}';

    protected $description = 'Fetch WB API data and store it in MySQL';

    public function handle(WbSyncService $syncService): int
    {
        if (! config('wb_api.key')) {
            $this->error('WB_API_KEY is not set in .env');

            return self::FAILURE;
        }

        $entity = $this->argument('entity') ?? 'all';
        $dateFrom = $this->option('from') ?: config('wb_api.date_from');
        $dateTo = $this->option('to') ?: (config('wb_api.date_to') ?: now()->toDateString());

        $entities = $entity === 'all'
            ? ['sales', 'orders', 'incomes', 'stocks']
            : [$entity];

        foreach ($entities as $name) {
            $from = $name === 'stocks' ? now()->toDateString() : $dateFrom;
            $to = $name === 'stocks' ? null : $dateTo;

            $this->info("Syncing {$name} (from {$from}".($to ? ", to {$to}" : '').')...');

            $syncService->syncEntity(
                $name,
                $from,
                $to,
                function (string $entityName, int $page, int $lastPage, int $rows) {
                    if ($page === 1 || $page === $lastPage || $page % 10 === 0) {
                        $this->line("  {$entityName}: page {$page}/{$lastPage}, rows {$rows}");
                    }
                }
            );
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
