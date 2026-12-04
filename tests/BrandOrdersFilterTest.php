<?php

namespace Modules\Sviat\OrdersExport;

use Okay\Core\EntityFactory;
use Okay\Entities\ProductsEntity;
use Okay\Entities\PurchasesEntity;
use Okay\Modules\Sviat\OrdersExport\Filters\BrandOrdersFilter;
use PHPUnit\Framework\TestCase;

/**
 * Бренд 3 має товари 30 і 31; їх купили в замовленнях 7 і 9.
 * Інша ланка (пошук хаба DeliveryFilter за номером відправлення) знайшла замовлення 5 і 7.
 */
class BrandOrdersFilterTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $productFilters = [];

    public function testBrandOnlyKeepsBrandOrders(): void
    {
        $this->assertSame([7, 9], $this->filter()->apply([], [3])['id']);
    }

    public function testBrandAfterSearchIntersects(): void
    {
        $filter = $this->filter()->apply($this->search([]), [3]);

        $this->assertSame([7], $filter['id']);
    }

    public function testSearchAfterBrandIntersects(): void
    {
        $filter = $this->search($this->filter()->apply([], [3]));

        $this->assertSame([7], $filter['id']);
    }

    public function testNoCommonOrderMatchesNothing(): void
    {
        $this->assertSame([-1], $this->filter()->apply(['id' => [5]], [3])['id']);
    }

    public function testScalarIdIsIntersectedToo(): void
    {
        $this->assertSame([9], $this->filter()->apply(['id' => 9], [3])['id']);
    }

    public function testBrandWithoutPurchasesMatchesNothing(): void
    {
        $this->assertSame([-1], $this->filter()->apply(['id' => [7]], [4])['id']);
    }

    public function testNoBrandLeavesFilterUntouched(): void
    {
        $this->assertSame(['id' => [5], 'status' => 1], $this->filter()->apply(['id' => [5], 'status' => 1], []));
        $this->assertSame([], $this->productFilters);
    }

    public function testBrandIdsAcceptListAndArray(): void
    {
        $this->assertSame([3, 12], BrandOrdersFilter::brandIds('3,12,3,x,-1'));
        $this->assertSame([3, 12], BrandOrdersFilter::brandIds(['3', 12, 0]));
        $this->assertSame([], BrandOrdersFilter::brandIds(null));
    }

    /** Та сама логіка, що в DeliveryFilter\Extenders\BackendExtender::searchByShipment(). */
    private function search(array $filter): array
    {
        $ids = [5, 7];
        if (isset($filter['id'])) {
            $ids = array_values(array_intersect($ids, array_map(intval(...), (array) $filter['id'])));
        }
        $filter['id'] = $ids === [] ? [0] : $ids;

        return $filter;
    }

    private function filter(): BrandOrdersFilter
    {
        $products = $this->createStub(ProductsEntity::class);
        $products->method('noLimit')->willReturnSelf();
        $products->method('cols')->willReturnSelf();
        $products->method('find')->willReturnCallback(function (array $filter): array {
            $this->productFilters[] = $filter;

            return $filter['brand_id'] === [3] ? ['30', '31'] : ['40'];
        });

        $purchases = $this->createStub(PurchasesEntity::class);
        $purchases->method('noLimit')->willReturnSelf();
        $purchases->method('cols')->willReturnSelf();
        $purchases->method('find')->willReturnCallback(
            static fn(array $filter): array => $filter['product_id'] === [30, 31] ? ['7', '9', '7'] : []
        );

        $factory = $this->createStub(EntityFactory::class);
        $factory->method('get')->willReturnMap([
            [ProductsEntity::class, $products],
            [PurchasesEntity::class, $purchases],
        ]);

        return new BrandOrdersFilter($factory);
    }
}
