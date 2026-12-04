<?php


namespace Okay\Modules\Sviat\OrdersExport\Extenders;

use Okay\Core\Modules\Extender\ExtensionInterface;
use Okay\Core\Request;
use Okay\Core\Settings;
use Okay\Modules\Sviat\OrdersExport\Filters\BrandOrdersFilter;

class BackendExtender implements ExtensionInterface
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Request $request,
        private readonly BrandOrdersFilter $brandOrders,
    ) {
    }

    public function buildFilter($filter)
    {
        return $this->filterByBrands($filter);
    }

    public function buildCountStatusesFilter($filter)
    {
        return $this->filterByBrands($filter);
    }

    private function filterByBrands($filter)
    {
        if (!is_array($filter) || !(bool) $this->settings->get('sviat__orders_export__show_orders_brand_filter')) {
            return $filter;
        }

        return $this->brandOrders->apply($filter, BrandOrdersFilter::brandIds($this->request->get('brand_ids')));
    }
}
