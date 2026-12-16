<?php

declare(strict_types=1);

namespace Thinktomorrow\Trader\Application\Promo\Preview;

use Illuminate\Support\Collection;
use Thinktomorrow\Trader\Application\Cart\Read\CartLine;
use Thinktomorrow\Trader\Domain\Model\Promo\PromoRepository;

final class FindAppliedPromoBadgesForCartLine
{
    public function __construct(private PromoRepository $promoRepository) {}

    /** @return Collection<int, PromoSuggestion> */
    public function get(CartLine $line, string $locale): Collection
    {
        $appliedDiscountsById = [];

        foreach ($line->getDiscounts() as $appliedDiscount) {
            $discountId = $appliedDiscount->getData('promo_discount_id');

            if ($discountId) {
                $appliedDiscountsById[$discountId] = $appliedDiscount;
            }
        }

        $badges = collect();

        if ($appliedDiscountsById === []) {
            return $badges;
        }

        foreach ($this->promoRepository->getAvailablePromos() as $promo) {
            if (! $promo->getData('show_on_cart_line', false)) {
                continue;
            }

            foreach ($promo->getDiscounts() as $discount) {
                $appliedDiscount = $appliedDiscountsById[$discount->getDiscountId()->get()] ?? null;

                if ($appliedDiscount === null) {
                    continue;
                }

                // Each badge shows the percentage of its own applied discount.
                $badges->push(PromoSuggestion::fromPromo($promo, $discount, $locale, [
                    'percentage' => (string) round((float) $appliedDiscount->getPercentage(), 2),
                ]));
            }
        }

        return $badges;
    }
}
