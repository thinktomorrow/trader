<?php

declare(strict_types=1);

namespace Thinktomorrow\Trader\Application\Product\ProductDetail;

use Thinktomorrow\Trader\Domain\Common\Price\ItemPrice;

/**
 * Informative class that holds info on the sale price origin
 */
final readonly class SaleDiscount
{
    public function __construct(
        public string $discountKey,
        public ItemPrice $resultingPrice,
    ) {}
}
