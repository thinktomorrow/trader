<?php

declare(strict_types=1);

namespace Thinktomorrow\Trader\Application\Promo\Preview;

use Thinktomorrow\Trader\Domain\Model\Promo\Discounts\Discount;
use Thinktomorrow\Trader\Domain\Model\Promo\Promo;

final readonly class PromoSuggestion
{
    public function __construct(
        public string $promoId,
        public string $discountId,
        public string $discountKey,
        public ?string $pdpDescription,
        public ?string $productBadgeText,
        public ?string $cartDescription,
        public ?string $cartShippingLabelDescription = null,
    ) {}

    /** @param array<string, string> $placeholders */
    public static function fromPromo(Promo $promo, Discount $discount, string $locale, array $placeholders = []): self
    {
        return new self(
            $promo->promoId->get(),
            $discount->getDiscountId()->get(),
            $discount::getMapKey(),
            self::localizedText($promo, 'pdp_description', $locale, $placeholders),
            self::localizedText($promo, 'product_badge_text', $locale, $placeholders),
            self::localizedText($promo, 'cart_description', $locale, $placeholders),
            self::localizedText($promo, 'cart_shipping_label_description', $locale, $placeholders),
        );
    }

    /** @param array<string, string> $placeholders */
    private static function localizedText(Promo $promo, string $key, string $locale, array $placeholders): ?string
    {
        $value = $promo->getData($key);
        $value = is_array($value)
            ? ($value[$locale] ?? $value[explode('_', $locale)[0]] ?? null)
            : $value;

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        preg_match_all('/(?<![\w:]):([a-z][a-z0-9_]*)\b/i', $value, $matches);

        $replacements = [];

        foreach ($matches[1] as $placeholder) {
            if (! isset($placeholders[$placeholder])) {
                return null;
            }

            $replacements[':'.$placeholder] = $placeholders[$placeholder];
        }

        return strtr($value, $replacements);
    }
}
