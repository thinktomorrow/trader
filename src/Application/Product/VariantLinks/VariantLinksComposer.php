<?php

declare(strict_types=1);

namespace Thinktomorrow\Trader\Application\Product\VariantLinks;

use Psr\Container\ContainerInterface;
use Thinktomorrow\Trader\Application\Product\ProductDetail\ProductDetail;
use Thinktomorrow\Trader\Application\Product\Taxa\ProductTaxonItem;
use Thinktomorrow\Trader\Application\Product\Taxa\VariantTaxonItem;
use Thinktomorrow\Trader\Domain\Common\Locale;
use Thinktomorrow\Trader\Domain\Model\Product\Product;
use Thinktomorrow\Trader\Domain\Model\Product\ProductId;
use Thinktomorrow\Trader\Domain\Model\Product\ProductRepository;
use Thinktomorrow\Trader\Domain\Model\Product\Variant\Variant;
use Thinktomorrow\Trader\Domain\Model\Product\Variant\VariantId;

class VariantLinksComposer
{
    private ProductRepository $productRepository;

    private ContainerInterface $container;

    public function __construct(ProductRepository $productRepository, ContainerInterface $container)
    {
        $this->productRepository = $productRepository;
        $this->container = $container;
    }

    /**
     * Compose all possible option combinations relative to the passed product variant. This is the action
     * used to determine the links behind each option on the product page, so we include a url as well.
     */
    public function get(ProductDetail $productDetail, Locale $locale): VariantLinks
    {
        $product = $this->productRepository->find(ProductId::fromString($productDetail->getProductId()));

        return $this->getForProduct($product, $productDetail, $locale);
    }

    public function getForProduct(Product $product, ProductDetail $productDetail, Locale $locale): VariantLinks
    {
        /**
         * When there are no variant properties set on the product, but there are
         * multiple variants, the variants themselves are used as links instead.
         * Here we use the option_title of the variant if present
         */
        if (count($productDetail->getProductVariantProperties()) < 1 || count($productDetail->getVariantProperties()) < 1) {
            return $this->composeLinksForEachVariant($product, $locale, VariantId::fromString($productDetail->getVariantId()));
        }

        return $this->composeLinksForEachVariantProperty($productDetail, $product, $locale);
    }

    private function composeLinksForEachVariant(Product $product, Locale $locale, VariantId $variantId): VariantLinks
    {
        $results = VariantLinks::empty();

        foreach ($product->getVariants() as $variant) {
            $variantLink = $this->container->get(VariantLink::class)::fromVariant($variant);
            $variantLink->setLocale($locale);

            if ($variant->variantId->equals($variantId)) {
                $variantLink->markActive();
            }

            $results = $results->add($variantLink);
        }

        return $results;
    }

    private function composeLinksForEachVariantProperty(ProductDetail $productDetail, Product $product, Locale $locale): VariantLinks
    {
        $results = VariantLinks::empty();
        $options = $productDetail->getProductVariantProperties();
        $selections = $this->resolvePropertySelections($product, $productDetail, $options);

        foreach ($options as $prop) {
            $selection = $selections[$prop->getTaxonId()];

            $variantLink = $this->container->get(VariantLink::class)::fromVariantProperty(
                $prop,
                $selection['variant'],
            );

            $variantLink->setLocale($locale);

            if ($selection['active']) {
                $variantLink->markActive();
            }

            // Merge any images
            $variantLink->setImages($prop->getImages());

            $results = $results->add($variantLink);
        }

        return $results;
    }

    /**
     * Resolve the destination and active state for every option in one pass so
     * subclasses can share selection context across links. Use a null variant
     * when an option has no destination; still return an entry for that option.
     *
     * @param  list<ProductTaxonItem>  $options
     * @return array<string|int, array{variant: ?Variant, active: bool}> Selections keyed by taxon ID.
     */
    protected function resolvePropertySelections(Product $product, ProductDetail $detail, array $options): array
    {
        $currentVariantProperties = $detail->getVariantProperties();
        $currentTaxonIds = array_map(fn (VariantTaxonItem $prop) => $prop->getTaxonId(), $currentVariantProperties);
        $selections = [];

        foreach ($options as $option) {
            $mergedVariantProperties = $this->mergeWithVariantProperties($currentVariantProperties, $option);
            $selections[$option->getTaxonId()] = [
                'variant' => $this->findVariantByProperties($product, $mergedVariantProperties),
                'active' => in_array($option->getTaxonId(), $currentTaxonIds),
            ];
        }

        return $selections;
    }

    /**
     * Merges a new option value into this set of variant options. Specifically for variant options it is
     * important that each option is only represented once. So a new option value will always replace
     * an option value with the same option reference.
     */
    protected function mergeWithVariantProperties(array $variantProperties, ProductTaxonItem $prop): array
    {
        $result = [];

        foreach ($variantProperties as $variantProp) {
            $result[] = ($variantProp->getTaxonomyId() === $prop->getTaxonomyId())
                ? $prop
                : $variantProp;
        }

        return $result;
    }

    protected function findVariantByProperties(Product $product, array $variantProperties): ?Variant
    {
        $taxonIds = array_map(fn (ProductTaxonItem|VariantTaxonItem $prop) => $prop->getTaxonId(), $variantProperties);

        foreach ($product->getVariants() as $variant) {
            if ($this->hasExactVariantPropertiesMatch($variant, $taxonIds)) {
                return $variant;
            }
        }

        return null;
    }

    protected function hasExactVariantPropertiesMatch(Variant $variant, array $taxonIds): bool
    {
        $variantTaxonIds = array_map(fn ($prop) => $prop->taxonId->get(), $variant->getVariantProperties());

        // array_diff with empty array returns unexpected results
        if (count($variantTaxonIds) < 1 || count($taxonIds) < 1) {
            return false;
        }

        return count(array_diff($variantTaxonIds, $taxonIds)) == 0;
    }
}
