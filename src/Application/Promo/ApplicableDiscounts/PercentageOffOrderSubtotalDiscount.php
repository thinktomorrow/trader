<?php

declare(strict_types=1);

namespace Thinktomorrow\Trader\Application\Promo\ApplicableDiscounts;

use Thinktomorrow\Trader\Application\Cart\PaymentMethod\PaymentMethodForCart;
use Thinktomorrow\Trader\Application\Cart\Read\Cart;
use Thinktomorrow\Trader\Application\Cart\ShippingProfile\ShippingProfileForCart;
use Thinktomorrow\Trader\Application\Promo\Preview\PromoPreviewProduct;
use Thinktomorrow\Trader\Application\VatRate\Allocator\VatAllocator;
use Thinktomorrow\Trader\Domain\Common\Cash\Cash;
use Thinktomorrow\Trader\Domain\Common\Cash\Percentage;
use Thinktomorrow\Trader\Domain\Common\Price\DefaultDiscountPrice;
use Thinktomorrow\Trader\Domain\Common\Price\DiscountPrice;
use Thinktomorrow\Trader\Domain\Model\Order\AppliedDiscount\DiscountableItem;
use Thinktomorrow\Trader\Domain\Model\Order\Order;
use Thinktomorrow\Trader\Domain\Model\Promo\Discounts\DiscountableType;
use Thinktomorrow\Trader\Domain\Model\Promo\Discounts\PercentageOffDiscount;

class PercentageOffOrderSubtotalDiscount extends BaseApplicableDiscount implements OrderSubtotalDiscount
{
    private Percentage $percentage;

    public static function getMapKey(): string
    {
        return PercentageOffDiscount::getMapKey();
    }

    protected static function fixedDiscountableType(): ?DiscountableType
    {
        return PercentageOffDiscount::fixedDiscountableType();
    }

    public function isApplicable(Order $order, DiscountableItem $discountable): bool
    {
        // This is a global discount: it only applies to the order total
        if (! $discountable instanceof Order) {
            return false;
        }

        return parent::isApplicable($order, $discountable);
    }

    public function promoPreviewPercentage(PromoPreviewProduct|Cart|ShippingProfileForCart|PaymentMethodForCart $subject, ?Cart $cart): ?string
    {
        return $this->percentage->get();
    }

    public function getDiscountPrice(Order $order, DiscountableItem $discountable): DiscountPrice
    {
        $discountMoney = Cash::from($order->getSubtotalExcl())->percentage($this->percentage);

        $remainingSubtotal = $order->getSubtotalExcl()->subtract($order->getDiscountTotalExcl());
        if ($discountMoney->greaterThanOrEqual($remainingSubtotal)) {
            $discountMoney = $remainingSubtotal;
        }

        return DefaultDiscountPrice::fromExcludingVat($discountMoney);
    }

    public static function fromMappedData(array $state, array $aggregateState, array $conditions, VatAllocator $vatAllocator): static
    {
        $discount = parent::fromMappedData($state, $aggregateState, $conditions, $vatAllocator);

        $data = json_decode($state['data'], true);
        $discount->percentage = Percentage::fromString($data['percentage']);

        return $discount;
    }
}
