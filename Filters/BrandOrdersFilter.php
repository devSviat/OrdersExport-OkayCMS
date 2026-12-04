<?php

namespace Okay\Modules\Sviat\OrdersExport\Filters;

use Okay\Core\EntityFactory;
use Okay\Entities\ProductsEntity;
use Okay\Entities\PurchasesEntity;

/** Обмежує фільтр замовлень тими, де є товар обраних брендів. */
final class BrandOrdersFilter
{
    public function __construct(private readonly EntityFactory $entityFactory)
    {
    }

    /**
     * Перетинає вже наявний `id` фільтра: інші ланки (пошук за номером відправлення в хабі
     * Sviat/DeliveryFilter) ставлять його до або після цієї, і жодна не має затерти іншу.
     *
     * @param array<string, mixed> $filter
     * @param list<int> $brandIds
     * @return array<string, mixed>
     */
    public function apply(array $filter, array $brandIds): array
    {
        if ($brandIds === []) {
            return $filter;
        }

        $orderIds = $this->orderIds($brandIds);
        if (isset($filter['id'])) {
            $orderIds = array_values(array_intersect($orderIds, array_map(intval(...), (array) $filter['id'])));
        }
        // Порожній список id фільтр ядра пропускає як «без умови», а [-1] не збігається ні з чим.
        $filter['id'] = $orderIds === [] ? [-1] : $orderIds;

        return $filter;
    }

    /** @return list<int> додатні унікальні id брендів із рядка «1,2» чи масиву */
    public static function brandIds(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        } elseif (!is_array($raw)) {
            return [];
        }

        return self::positiveIds($raw);
    }

    /**
     * @param list<int> $brandIds
     * @return list<int>
     */
    private function orderIds(array $brandIds): array
    {
        $productIds = self::positiveIds(
            $this->entityFactory->get(ProductsEntity::class)->noLimit()->cols(['id'])->find(['brand_id' => $brandIds])
        );
        if ($productIds === []) {
            return [];
        }

        return self::positiveIds(
            $this->entityFactory->get(PurchasesEntity::class)->noLimit()->cols(['order_id'])->find(['product_id' => $productIds])
        );
    }

    /**
     * @param array<mixed> $values
     * @return list<int>
     */
    private static function positiveIds(array $values): array
    {
        $ids = array_filter(array_map(intval(...), $values), static fn(int $id): bool => $id > 0);

        return array_values(array_unique($ids));
    }
}
