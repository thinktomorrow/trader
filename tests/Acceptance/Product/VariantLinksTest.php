<?php

declare(strict_types=1);

namespace Tests\Acceptance\Product;

use Tests\TestHelpers;
use Thinktomorrow\Trader\Application\Product\ProductDetail\ProductDetail;
use Thinktomorrow\Trader\Application\Product\VariantLinks\VariantLinks;
use Thinktomorrow\Trader\Application\Product\VariantLinks\VariantLinksComposer;
use Thinktomorrow\Trader\Domain\Common\Locale;
use Thinktomorrow\Trader\Domain\Model\Product\Product;
use Thinktomorrow\Trader\Domain\Model\Product\Variant\VariantId;
use Thinktomorrow\Trader\Domain\Model\Taxonomy\TaxonomyType;
use Thinktomorrow\Trader\Infrastructure\Test\TestContainer;

class VariantLinksTest extends ProductContext
{
    use TestHelpers;

    public function test_a_subclass_can_override_the_destination_and_active_state_of_a_property_link(): void
    {
        $catalog = $this->catalogContext;
        $catalog->createTaxonomy('finish', TaxonomyType::variant_property->value);
        $catalog->createTaxon('matte', 'finish');
        $product = $catalog->createProduct();
        $catalog->createVariant($product, 'variant-bbb');
        $catalog->linkProductToTaxon($product, 'matte');
        $catalog->linkVariantToTaxon($product->productId->get(), 'variant-aaa', 'matte');
        $repos = $catalog->repos();
        $detail = $repos->productDetailRepository()->findProductDetail(VariantId::fromString('variant-aaa'));
        $locale = Locale::fromString('fr');

        $composer = new class($repos->productRepository(), new TestContainer) extends VariantLinksComposer
        {
            protected function resolvePropertySelections(Product $product, ProductDetail $detail, array $options): array
            {
                return [
                    'matte' => [
                        'variant' => $product->findVariant(VariantId::fromString('variant-bbb')),
                        'active' => false,
                    ],
                ];
            }
        };

        $defaultLink = $repos->variantLinksComposer()->get($detail, $locale)->getGrouped()['finish'][0];
        $customLink = $composer->get($detail, $locale)->getGrouped()['finish'][0];

        $this->assertSame('/variant-aaa', $defaultLink->getUrl());
        $this->assertTrue($defaultLink->isActive());
        $this->assertSame('/variant-bbb', $customLink->getUrl());
        $this->assertFalse($customLink->isActive());
    }

    public function test_it_can_compose_links_from_a_loaded_product_without_reloading_it(): void
    {
        $product = $this->catalogContext->createProduct();
        $this->catalogContext->createVariant($product->productId->get(), 'variant-bbb');
        $productDetail = $this->catalogContext->repos()->productDetailRepository()->findProductDetail($product->getVariants()[0]->variantId);
        $composer = $this->catalogContext->repos()->variantLinksComposer();
        $locale = Locale::fromString('fr');
        $expected = $composer->get($productDetail, $locale);
        $this->catalogContext->repos()->productRepository()->delete($product->productId);

        $links = $composer->getForProduct($product, $productDetail, $locale);

        $this->assertCount(2, $links);
        $this->assertEquals($expected, $links);
        $this->assertSame('variant-aaa option title fr', $links[0]->getLabel());
        $this->assertSame('/variant-bbb', $links[1]->getUrl());
    }

    public function test_it_can_compose_variant_links()
    {
        $product = $this->catalogContext->createProduct();
        $variant1 = $this->catalogContext->createVariant($product->productId->get(), 'variant-bbb');
        $variant2 = $this->catalogContext->createVariant($product->productId->get(), 'variant-ccc');

        $productDetail = $this->catalogContext->repos()->productDetailRepository()->findProductDetail($product->getVariants()[0]->variantId);

        $links = $this->catalogContext->repos()->variantLinksComposer()->get(
            $productDetail,
            Locale::fromString('nl')
        );

        $this->assertCount(3, $links);
        $this->assertInstanceOf(VariantLinks::class, $links);
    }

    public function test_it_can_compose_variant_links_url_and_label()
    {
        $product = $this->catalogContext->createProduct();
        $variant1 = $this->catalogContext->createVariant($product->productId->get(), 'variant-bbb');
        $variant2 = $this->catalogContext->createVariant($product->productId->get(), 'variant-ccc');

        $productDetail = $this->catalogContext->repos()->productDetailRepository()->findProductDetail($product->getVariants()[0]->variantId);

        $links = $this->catalogContext->repos()->variantLinksComposer()->get(
            $productDetail,
            Locale::fromString('nl')
        );

        $this->assertEquals('/variant-aaa', $links[0]->getUrl());
        $this->assertEquals('/variant-bbb', $links[1]->getUrl());
        $this->assertEquals('/variant-ccc', $links[2]->getUrl());

        $this->assertEquals('variant-aaa option title nl', $links[0]->getLabel());
        $this->assertEquals('variant-bbb option title nl', $links[1]->getLabel());
        $this->assertEquals('variant-ccc option title nl', $links[2]->getLabel());
    }

    public function test_it_can_compose_variant_links_label_per_locale()
    {
        $product = $this->catalogContext->createProduct();

        $productDetail = $this->catalogContext->repos()->productDetailRepository()->findProductDetail($product->getVariants()[0]->variantId);

        $links = $this->catalogContext->repos()->variantLinksComposer()->get(
            $productDetail,
            Locale::fromString('fr')
        );

        $this->assertEquals('variant-aaa option title fr', $links[0]->getLabel());
    }
}
