<?php

namespace App\Services;

use App\Models\WbIncome;
use App\Models\WbOrder;
use App\Models\WbSale;
use App\Models\WbStock;
use App\Models\WbSyncLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class WbSyncService
{
    public function __construct(private readonly WbApiClient $client)
    {
    }

    public function syncAll(?callable $onProgress = null): void
    {
        $dateFrom = config('wb_api.date_from');
        $dateTo = config('wb_api.date_to') ?: now()->toDateString();

        $this->syncEntity('sales', $dateFrom, $dateTo, $onProgress);
        $this->syncEntity('orders', $dateFrom, $dateTo, $onProgress);
        $this->syncEntity('incomes', $dateFrom, $dateTo, $onProgress);
        $this->syncEntity('stocks', now()->toDateString(), null, $onProgress);
    }

    public function syncEntity(string $entity, string $dateFrom, ?string $dateTo = null, ?callable $onProgress = null): WbSyncLog
    {
        $log = WbSyncLog::create([
            'entity' => $entity,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'status' => 'running',
        ]);

        try {
            $page = 1;
            $rowsSynced = 0;

            do {
                $query = [
                    'dateFrom' => $dateFrom,
                    'page' => $page,
                ];

                if ($dateTo !== null) {
                    $query['dateTo'] = $dateTo;
                }

                $payload = $this->client->fetch($entity, $query);
                $items = $payload['data'] ?? [];

                if ($items !== []) {
                    $this->persist($entity, $items);
                    $rowsSynced += count($items);
                }

                $log->update(['pages_synced' => $page, 'rows_synced' => $rowsSynced]);

                if ($onProgress) {
                    $onProgress($entity, $page, (int) ($payload['meta']['last_page'] ?? $page), $rowsSynced);
                }

                $lastPage = (int) ($payload['meta']['last_page'] ?? 1);
                $page++;

                if ($page <= $lastPage) {
                    usleep((int) config('wb_api.delay_ms', 500) * 1000);
                }
            } while ($page <= $lastPage);

            $log->update([
                'status' => 'completed',
                'finished_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            $log->update([
                'status' => 'failed',
                'message' => mb_substr($exception->getMessage(), 0, 2000),
                'finished_at' => now(),
            ]);

            throw $exception;
        }

        return $log->fresh();
    }

    private function persist(string $entity, array $items): void
    {
        $rows = array_values(array_filter(
            array_map(fn (array $item) => $this->mapRow($entity, $item), $items),
            fn (array $row) => $this->isValidRow($entity, $row)
        ));

        if ($rows === []) {
            return;
        }
        $rows = array_map(fn (array $row) => array_merge($row, [
            'created_at' => now(),
            'updated_at' => now(),
        ]), $rows);

        match ($entity) {
            'sales' => WbSale::upsert($rows, ['sale_id'], $this->updateColumns(WbSale::class, $rows[0] ?? [])),
            'orders' => WbOrder::upsert($rows, ['g_number', 'barcode', 'last_change_date', 'nm_id', 'odid'], $this->updateColumns(WbOrder::class, $rows[0] ?? [])),
            'incomes' => WbIncome::upsert($rows, ['income_id', 'barcode', 'supplier_article'], $this->updateColumns(WbIncome::class, $rows[0] ?? [])),
            'stocks' => WbStock::upsert($rows, ['date', 'barcode', 'warehouse_name', 'nm_id', 'supplier_article'], $this->updateColumns(WbStock::class, $rows[0] ?? [])),
            default => throw new \InvalidArgumentException("Unknown entity: {$entity}"),
        };
    }

    private function updateColumns(string $modelClass, array $sample): array
    {
        /** @var Model $model */
        $model = new $modelClass;
        $keys = array_keys($sample);

        return array_values(array_diff($keys, ['created_at']));
    }

    private function isValidRow(string $entity, array $row): bool
    {
        return match ($entity) {
            'sales' => ! empty($row['sale_id']),
            'orders' => ! empty($row['g_number']),
            'incomes' => ! empty($row['income_id']),
            'stocks' => ! empty($row['date']) && ! empty($row['barcode']),
            default => false,
        };
    }

    private function mapRow(string $entity, array $item): array
    {
        return match ($entity) {
            'sales' => [
                'sale_id' => (string) $item['sale_id'],
                'g_number' => $item['g_number'] ?? null,
                'date' => $this->date($item['date'] ?? null),
                'last_change_date' => $this->date($item['last_change_date'] ?? null),
                'supplier_article' => $item['supplier_article'] ?? null,
                'tech_size' => $item['tech_size'] ?? null,
                'barcode' => isset($item['barcode']) ? (string) $item['barcode'] : null,
                'total_price' => $this->decimal($item['total_price'] ?? null),
                'discount_percent' => isset($item['discount_percent']) ? (string) $item['discount_percent'] : null,
                'is_supply' => $this->bool($item['is_supply'] ?? null),
                'is_realization' => $this->bool($item['is_realization'] ?? null),
                'promo_code_discount' => $item['promo_code_discount'] ?? null,
                'warehouse_name' => $item['warehouse_name'] ?? null,
                'country_name' => $item['country_name'] ?? null,
                'oblast_okrug_name' => $item['oblast_okrug_name'] ?? null,
                'region_name' => $item['region_name'] ?? null,
                'income_id' => isset($item['income_id']) ? (string) $item['income_id'] : null,
                'odid' => isset($item['odid']) ? (string) $item['odid'] : null,
                'spp' => isset($item['spp']) ? (string) $item['spp'] : null,
                'for_pay' => $this->decimal($item['for_pay'] ?? null),
                'finished_price' => $this->decimal($item['finished_price'] ?? null),
                'price_with_disc' => $this->decimal($item['price_with_disc'] ?? null),
                'nm_id' => isset($item['nm_id']) ? (string) $item['nm_id'] : null,
                'subject' => $item['subject'] ?? null,
                'category' => $item['category'] ?? null,
                'brand' => $item['brand'] ?? null,
                'is_storno' => $this->bool($item['is_storno'] ?? null),
            ],
            'orders' => [
                'g_number' => (string) $item['g_number'],
                'date' => $this->dateTime($item['date'] ?? null),
                'last_change_date' => $this->date($item['last_change_date'] ?? null),
                'supplier_article' => $item['supplier_article'] ?? null,
                'tech_size' => $item['tech_size'] ?? null,
                'barcode' => isset($item['barcode']) ? (string) $item['barcode'] : null,
                'total_price' => $this->decimal($item['total_price'] ?? null),
                'discount_percent' => $item['discount_percent'] ?? null,
                'warehouse_name' => $item['warehouse_name'] ?? null,
                'oblast' => $item['oblast'] ?? null,
                'income_id' => isset($item['income_id']) ? (string) $item['income_id'] : null,
                'odid' => isset($item['odid']) ? (string) $item['odid'] : null,
                'nm_id' => isset($item['nm_id']) ? (string) $item['nm_id'] : null,
                'subject' => $item['subject'] ?? null,
                'category' => $item['category'] ?? null,
                'brand' => $item['brand'] ?? null,
                'is_cancel' => $this->bool($item['is_cancel'] ?? null),
                'cancel_dt' => $this->dateTime($item['cancel_dt'] ?? null),
            ],
            'incomes' => [
                'income_id' => (string) $item['income_id'],
                'number' => $item['number'] ?? null,
                'date' => $this->date($item['date'] ?? null),
                'last_change_date' => $this->date($item['last_change_date'] ?? null),
                'supplier_article' => $item['supplier_article'] ?? null,
                'tech_size' => $item['tech_size'] ?? null,
                'barcode' => isset($item['barcode']) ? (string) $item['barcode'] : null,
                'quantity' => $item['quantity'] ?? null,
                'total_price' => $this->decimal($item['total_price'] ?? null),
                'date_close' => $this->date($item['date_close'] ?? null),
                'warehouse_name' => $item['warehouse_name'] ?? null,
                'nm_id' => isset($item['nm_id']) ? (string) $item['nm_id'] : null,
            ],
            'stocks' => [
                'date' => $this->date($item['date'] ?? null),
                'last_change_date' => $this->date($item['last_change_date'] ?? null),
                'supplier_article' => $item['supplier_article'] ?? null,
                'tech_size' => $item['tech_size'] ?? null,
                'barcode' => isset($item['barcode']) ? (string) $item['barcode'] : null,
                'quantity' => $item['quantity'] ?? null,
                'is_supply' => $this->bool($item['is_supply'] ?? null),
                'is_realization' => $this->bool($item['is_realization'] ?? null),
                'quantity_full' => $item['quantity_full'] ?? null,
                'warehouse_name' => $item['warehouse_name'] ?? null,
                'in_way_to_client' => $item['in_way_to_client'] ?? null,
                'in_way_from_client' => $item['in_way_from_client'] ?? null,
                'nm_id' => isset($item['nm_id']) ? (string) $item['nm_id'] : null,
                'subject' => $item['subject'] ?? null,
                'category' => $item['category'] ?? null,
                'brand' => $item['brand'] ?? null,
                'sc_code' => isset($item['sc_code']) ? (string) $item['sc_code'] : null,
                'price' => $this->decimal($item['price'] ?? null),
                'discount' => isset($item['discount']) ? (string) $item['discount'] : null,
            ],
            default => throw new \InvalidArgumentException("Unknown entity: {$entity}"),
        };
    }

    private function date(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toDateString();
    }

    private function dateTime(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->toDateTimeString();
    }

    private function decimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function bool(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        return (bool) $value;
    }
}
