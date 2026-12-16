<?php

namespace Thinktomorrow\Trader\Application\Common;

use Thinktomorrow\Trader\Application\Product\ProductDetail\SaleDiscount;
use Thinktomorrow\Trader\Domain\Common\Price\ItemPrice;
use Thinktomorrow\Trader\Domain\Model\Product\Variant\VariantSalePrice;
use Thinktomorrow\Trader\Domain\Model\Product\Variant\VariantUnitPrice;
use Thinktomorrow\Trader\Domain\Model\Promo\Discounts\SalePriceSystemDiscount;

trait RendersVariantPrices
{
    use HasLocale;
    use RendersMoney;

    private ?SaleDiscount $saleDiscount = null;

    protected VariantSalePrice $salePrice;

    protected VariantUnitPrice $unitPrice;

    public function getUnitPrice(): VariantUnitPrice
    {
        return $this->unitPrice;
    }

    public function getSalePrice(): VariantSalePrice
    {
        return $this->salePrice;
    }

    public function getSaleDiscountPrice(): ItemPrice
    {
        return $this->unitPrice->subtract($this->salePrice);
    }

    public function getFormattedUnitPriceExcl(): string
    {
        return $this->renderMoney(
            $this->getUnitPrice()->getExcludingVat(),
            $this->getLocale()
        );
    }

    public function getFormattedUnitPriceIncl(): string
    {
        return $this->renderMoney(
            $this->getUnitPrice()->getIncludingVat(),
            $this->getLocale()
        );
    }

    public function getFormattedSalePriceExcl(): string
    {
        return $this->renderMoney(
            $this->getSalePrice()->getExcludingVat(),
            $this->getLocale()
        );
    }

    public function getFormattedSalePriceIncl(): string
    {
        return $this->renderMoney(
            $this->getSalePrice()->getIncludingVat(),
            $this->getLocale()
        );
    }

    public function getFormattedVatRate(): string
    {
        return $this->salePrice->getVatPercentage()->get();
    }

    public function onSale(): bool
    {
        return $this->getSaleDiscount() !== null;
    }

    public function getFormattedSaleDiscountPriceExcl(): string
    {
        return $this->renderMoney(
            $this->getSaleDiscountPrice()->getExcludingVat(),
            $this->getLocale()
        );
    }

    public function getFormattedSaleDiscountPriceIncl(): string
    {
        return $this->renderMoney(
            $this->getSaleDiscountPrice()->getIncludingVat(),
            $this->getLocale()
        );
    }

    public function getSaleDiscountPercentage(): int
    {
        $unitPrice = $this->getUnitPrice()->getExcludingVat()->getAmount();
        $salePrice = $this->getSalePrice()->getExcludingVat()->getAmount();

        if ($unitPrice == 0) {
            return 0;
        }

        $percentage = (($unitPrice - $salePrice) / $unitPrice) * 100;

        return round($percentage);
    }

    public function getSaleDiscount(): ?SaleDiscount
    {
        if ($this->saleDiscount !== null) {
            return $this->saleDiscount;
        }

        return $this->getDefaultSalePriceDiscount();
    }

    private function getDefaultSalePriceDiscount(): ?SaleDiscount
    {
        $salePrice = $this->getSalePrice();

        if (! $salePrice->getIncludingVat()->lessThan($this->getUnitPrice()->getIncludingVat())) {
            return null;
        }

        return new SaleDiscount(SalePriceSystemDiscount::getMapKey(), $salePrice);
    }

    public function considerSaleDiscount(SaleDiscount $candidate): bool
    {
        $currentPrice = $this->getSaleDiscount()?->resultingPrice ?? $this->getUnitPrice();

        // Keep the existing offer when the alternative does not lower what the shopper pays.
        if (! $candidate->resultingPrice->getIncludingVat()->lessThan($currentPrice->getIncludingVat())) {
            return false;
        }

        $this->saleDiscount = $candidate;

        return true;
    }

    public function getDisplayedPrice(): ItemPrice
    {
        return $this->getSaleDiscount()?->resultingPrice ?? $this->getUnitPrice();
    }

    public function getFormattedDisplayedPriceIncl(): string
    {
        return $this->renderMoney($this->getDisplayedPrice()->getIncludingVat(), $this->getLocale());
    }
}
