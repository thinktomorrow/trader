# Changelog

Important changes will be notified in this file

## Unreleased

## 2026-12-21 - 0.11.4

- Fixed: Saving order no longer erases order logs that might have occurred during object retrieval and save.

## 2026-12-16 - 0.11.3

- Added: `VariantLinksComposer` subclasses can override `mergeWithVariantProperties()`,
  `findVariantByProperties()` and `hasExactVariantPropertiesMatch()` to customize how variant links are resolved.
- Added: `ProductDetail` can track the source of the displayed sale price and accept a candidate promo price only
  when it lowers the VAT-inclusive price. Product promo previews use that selected price and its discount key.
- Changed: custom `ProductDetail` implementations must provide `getSaleDiscount()`, `considerSaleDiscount()`,
  `getDisplayedPrice()` and `getFormattedDisplayedPriceIncl()`. Use `RendersVariantPrices` for the default behavior.
- Added: localized product promo text supports `:percentage` for sale-price and percentage-off subtotal discounts.
  Promo text with an unresolved placeholder is hidden.
- Changed: custom `ApplicableDiscount` implementations that do not extend `BaseApplicableDiscount` must provide
  `promoPreviewPercentage()`. Return `null` when the preview cannot advertise a percentage.
- Fixed: cart-line promo badges fill `:percentage` with their own applied discount percentage, calculated
  against the unit price so it stays the same when the line quantity changes.

## 2026-12-15 - 0.11.2

- Added: `VariantLinksComposer` subclasses can override `resolvePropertySelections()` to customize the destination and
  active state of variant property links.

## 2026-12-15 - 0.11.1

- Added: `MissingVariants` subclasses can exclude taxa from the variant matrix and opt in to reporting missing values
  for a single taxonomy.

## 2026-11-28 - 0.11.0

- Changed: checkout shipping labels use independent `show_on_checkout_shipping_label` and localized
  `cart_shipping_label_description` promo fields; `cart_description` and `show_on_cart` control cart incentives.
  Update callers of `FindCartPromoIncentives::forShippingProfile()` and existing promo data; see the
  [promo preview upgrade instructions](upgrade-0.10-to-0.11.md#5-set-up-promo-previews-and-cache-invalidation).
- Added: cart and merchant-order shipping/payment read models expose VAT-inclusive cost, discount and total prices,
  including formatted variants. Inclusive service inputs remain authoritative; exclusive inputs follow the order's
  product VAT mix. See the [service pricing upgrade instructions](upgrade-0.10-to-0.11.md#service-prices-including-vat).
- Changed: shipping and payment promo previews now use offered `ShippingProfileForCart` and `PaymentMethodForCart`
  choices instead of selected `CartShipping` and `CartPayment`. `FindCartPromoIncentives::get()` accepts offered
  choices;
  `forShippingProfile()` and `forPaymentMethod()` return per-choice incentives only for `Applicable` or
  `AlreadyEligible`
  promos with `show_on_cart` and a localized `cart_description`, excluding promos already applied in the cart. Custom
  preview signatures and callers must be updated; see
  the [promo preview upgrade instructions](upgrade-0.10-to-0.11.md#5-set-up-promo-previews-and-cache-invalidation).
- Added: product promo preview with `Applicable`, `Conditional`, `AlreadyEligible` and `Irrelevant` outcomes, two
  Collections for the product page, opt-in presentation fields, cart incentives and applied cart-line badges. Active
  automatic and coupon promos can both participate; applicable discounts determine preview relevance and conditions
  evaluate preview progress. Cart incentives exclude promos already applied anywhere in the cart.
- Changed: product-page order promos appear only when adding the product meets a condition or moves the cart toward it;
  promos already eligible without the product and coupon-only order promos are hidden there. Cart incentives also
  consider offered shipping and payment choices for registered discount types. See the
  [promo preview upgrade instructions](upgrade-0.10-to-0.11.md#5-set-up-promo-previews-and-cache-invalidation).
- Added: `MemoizedMysqlPromoRepository` and `PromoCache` to cache available promos for at most 60 minutes, refresh at
  promo start/end transitions, and invalidate after repository writes. Direct database promo writes must explicitly
  clear `PromoCache`; see the [upgrade guide](upgrade-0.10-to-0.11.md#5-set-up-promo-previews-and-cache-invalidation).
- Changed: discount selection now evaluates compatible promo combinations by final VAT-inclusive order total,
  repricing shipping and payment after product discounts. Existing promo priorities and stacking behavior need
  verification; see the [discount upgrade guide](upgrade-0.10-to-0.11.md).
- Added: `combines_with` (target types `line`, `order`, `shipping`, `payment`) and
  `multiple_product_discounts_per_line` replace the `is_combinable` boolean. Both promos must allow the other's
  types; stacking product discounts on one line requires both stacking flags. The migrations backfill the legacy
  boolean, then drop it.
- Added: `discountable_type` on `trader_promo_discounts`. The migration backfills only built-in `sale_price`,
  `fixed_amount` and `percentage_off` discounts; projects must backfill custom discount keys before loading promos.
  See the [data migration steps](upgrade-0.10-to-0.11.md#2-plan-the-schema-and-data-migration).
- Added: `CreatePromoDiscount`, `UpdatePromoDiscount` and `DeletePromoDiscount` commands on `PromoApplication` for
  managing one discount at a time, including its conditions and an explicit target type for custom discounts.
- Changed: `CreatePromo`, `CreateSystemPromo` and `UpdatePromo` now take a combines-with list and a
  product-discount-stacking flag instead of `isCombinable`. Update positional constructor calls.
- Changed: `UpdatePromo` no longer accepts or replaces discounts; `Promo` exposes targeted discount operations instead
  of `updateDiscounts()`. Update admin and import flows to retain existing discount IDs; see the
  [promo command upgrade instructions](upgrade-0.10-to-0.11.md#3-update-promo-commands-and-admin-workflows).
- Changed: promo discount condition input is now `ConditionDTO` instead of `UpdateCondition`, shared by create and
  update.
- Removed: unused `UpdateDiscount` command. Use `UpdatePromoDiscount` via `PromoApplication::updatePromoDiscount()`
  to change an existing promo discount. See the
  [promo command upgrade instructions](upgrade-0.10-to-0.11.md#3-update-promo-commands-and-admin-workflows).
- Fixed: changing promo properties no longer removes existing discounts; the sale-price system discount is created via
  the dedicated discount command.
- Removed: `CreateCouponPromo`; create coupon promos with `CreatePromo` and a non-null coupon code instead. See the
  [promo command upgrade instructions](upgrade-0.10-to-0.11.md#3-update-promo-commands-and-admin-workflows).
- Removed: `ApplyPromoToOrder` and `PromoApplicationScope`; cart discount selection now uses
  `SelectBestPromoCombination`. Update direct consumers before upgrading. See the
  [custom integration upgrade instructions](upgrade-0.10-to-0.11.md#4-migrate-custom-discount-integrations).
- Removed: deprecated `AdjustOrderVatSnapshot` alias. Inject and call `AdjustOrderPricingSnapshot` instead; update
  project-specific commands and cart actions before upgrading. See the
  [custom integration upgrade instructions](upgrade-0.10-to-0.11.md#4-migrate-custom-discount-integrations).
- Removed: legacy `OrderPromoRepository`, order/line discount application classes and order discount model namespace.
  Custom factories and implementations must migrate to `ApplicableDiscounts` / `ApplicableConditions` and
  `Domain\Model\Order\AppliedDiscount`; see
  the [custom integration guide](upgrade-0.10-to-0.11.md#4-migrate-custom-discount-integrations).

## 2026-10-22 - 0.10.3

- Changed: customer registration now reports an existing email address as a field validation error instead of
  redirecting to login and optionally resending a verification email.
- Added: configurable customer registration middleware, rate limited to ten attempts per minute by default.
- Added: `ShippingProfile::nextFreeShippingThreshold()` to find the next free shipping tariff for an order subtotal.

## 2026-09-12 - 0.10.1

- Added: `VariantLinksComposer::getForProduct()` to avoid duplicate product find queries when rendering variant links
  for a product.
- Changed: cart refresh loads variants once and reuses them for line and VAT adjustments, avoiding duplicate queries.
- Changed: empty cart variant lookups no longer query the database.
- Fixed: bulk cart variant loading now includes personalisations for all requested products.
- Fixed: system promotions are excluded from regular marketing promotions, allowing system, marketing and coupon
  discounts to combine correctly.

## 2026-09-10 - 0.10.0

### Breaking changes

- Added explicit `TaxMode` authority (inclusive / exclusive) for shipping tariffs, payment rates and fixed order
  discounts.
- Added authority methods to item, service and discount price contracts and preserved gross authority when VAT rates
  change.
- Changed VAT allocation to preserve authoritative gross service and discount amounts while allocating taxable bases
  net-first.
- Changed VAT and order total result objects to reject inconsistent taxable-base, VAT and gross totals.
- Changed cart refresh ordering so VAT rates and line discounts are resolved before shipping tariffs and service
  discounts.
- Changed pro-rata allocation to integer-safe largest-remainder allocation with deterministic VAT-rate ordering.
- Removed the configurable VAT rounding strategy; item totals now always round VAT on the full line amount.
- Removed `VatRoundingStrategy`, `TraderConfig::getVatRoundingStrategy()` and the `vat_rounding_strategy` config key.
- Replaced `TraderConfig::areItemDiscountsCalculatedExcludingVat()` with `getItemDiscountTaxMode()` and added
  `doesTariffInputIncludeVat()`.
- Renamed the order VAT snapshot API to pricing snapshot terminology: `OrderVatSnapshot`, `WithOrderVatSnapshot`,
  `AdjustOrderVatSnapshot`, related order methods and snapshot exceptions have pricing-named replacements. This is an
  intentional API break; migrate consumers to the new names even though the old adjuster has a temporary deprecated
  wrapper.
- Moved taxonomy filter queries from `TaxonomyRepository` to the application-level `TaxonomyItemRepository`.
- Changed `LineDiscount::fromMappedData()` and `OrderDiscount::fromMappedData()` to require a `VatAllocator`, and
  replaced `LineDiscount::setCalculateExcludingVat()` with `setCalculationTaxMode()`.

See [the 0.9.x to 0.10.0 upgrade guide](upgrade-0.9-to-0.10.md) for all required consumer changes.

### Added

- Added `OrderServicePriceResolver` to resolve order-dependent shipping and payment prices without coupling cart
  services to `VatAllocator`.
- Added persisted service gross amounts, tax modes and an order `pricing_fingerprint`.
- Added `OrderPricingApplication` and `trader:recalculate-order-pricing` to safely inspect or recalculate one order's
  atomic pricing snapshot. Frozen orders cannot be silently repriced.
- Added domain state-reader contracts for merchant order, payment and shipping state checks.

### Changed

- Orders now persist one validated `OrderPricingSnapshot` containing component totals, VAT lines and a pricing
  fingerprint. Confirmed and paid orders retain their frozen historical pricing.
- Tariff, payment method and fixed discount inputs support explicit `inclusive` or `exclusive` tax authority.
- `VatPercentage::fromString()` now accepts only non-negative decimal values with at most six decimal places.
- Cart refresh now reprices and revalidates the selected payment method, removing it when it no longer exists or is not
  available.
- Order discounts now also apply to payment costs.

### Migration and schema notes

- Added `tax_mode` to `trader_shipping_profile_tariffs`, `trader_payment_methods` and `trader_order_discounts`.
- Added `cost_incl`, `discount_incl`, `total_incl` and `cost_tax_mode` to `trader_order_shipping` and
  `trader_order_payment`.
- Added nullable `pricing_fingerprint` to `trader_orders`.
- Existing tariffs, payment methods and service records remain exclusive-VAT authoritative. Existing order discounts
  with a populated `total_incl` are backfilled as inclusive.
- Projects that ran an unreleased intermediate migration containing `vat_calculation_fingerprint` must inspect and
  reconcile that column before deployment if `pricing_fingerprint` also exists.

### Fixed

- Fixed item authority loss during VAT aggregation and multiplication.
- Fixed combined promo discount accumulation.
- Fixed cent allocation by using integer-safe largest-remainder allocation with deterministic VAT-rate ordering.

## 2026-09-03 - 0.9.8

- Fixed: Laravel Pint is now a flexible development dependency and no longer constrains consuming applications.
- Fixed: the codestyle workflow no longer rewrites the package dependency manifest.

## 2026-08-29 - 0.9.7

- Added: generic `TaxonHierarchy` queries for descendants, ancestors and nested taxon membership.
- Changed: existing taxon filter, flattened taxon and main category queries now share the hierarchy implementation.
- Added: composable shipping profile eligibility rules and order-aware available shipping profile query.
- Note: applications replacing the shipping eligibility binding must retain the package's online and country rules.
- Changed: explicitly selecting an unavailable shipping profile now throws `ShippingProfileIsNotAvailable` before
  mutating the order.
- Changed: cart refresh silently removes a selected shipping profile that is no longer available.
- Fixed: unrestricted shipping profiles remain available when a shipping country is selected, while restricted profiles
  require a matching country.

## 2026-07-29 - 0.9.6

- Added: CustomerAlreadyExists exception to be thrown when creating a customer with an existing email address.
- Added: trader-auth.status.verification_notice text used to notify when a customer needs to verify their email address.

## 2026-06-04 - 0.9.5

- Fixed: shipping and payment cost totals now use `getShippingCostTotal()` / `getPaymentCostTotal()` in
  `WithOrderTotals` so service-level discounts are correctly reflected in order totals.
- Added: `getLabel(): ?string` method to `MerchantOrderDiscount` interface and `OrderReadDiscount`.

## 2026-05-18 - 0.9.4

- Fixed: DefaultVariantTaxonItem failed when data was NULL
- Added: `GridRepository::filterByVariantIds(array $variant_ids): static;` to filter on variant ids instead of product
  ids
- Added: `GridRepository::filterByExplicitVariantIds(array $variant_ids): static;`to filter on variant ids but also
  allowing non grid variants to be returned

## 2026-04-29 - 0.9.3

- Add CustomerCreated event

## 2026-04-16 - 0.9.2

- Fixed: pivot order of product/variant taxa

## 2026-04-14 - 0.9.1

- Fixed: prevent taxa rows with `NULL` pivot data from being dropped during repository hydration in
  `MysqlProductRepository` and `MysqlVariantRepository` by using null-safe concatenation in taxa select statements.
- Fixed: taxon findMany ordering for UUID ids
- Fixed: Issue where UpdateShippingAddress and UpdateBillingAddress removed existing data.
- Fixed: static analysis errors level 1
- Added: `VatRoundingStrategy::getDefault()` and `VatRoundingStrategy::fromStringOrDefault()` to centralize fallback
  behavior.
- Added: Extra Snapshot validation before saving order
- Added: Specific VatSnapshotMismatchException in case vat snapshot of an order is invalid.
- Added: TaxonomyItem::getData () method
- Added: Laravel boost guideline
- Added: laravel/pint as codestyle + ran pint
- Changed: Default VAT rounding strategy is now line-based.
- Changed: Fallback VAT rounding behavior now consistently follows the centralized default strategy.

## 2026-03-17 - 0.9.0

### Breaking changes

- Added methods to `TraderConfig`: `areItemDiscountsCalculatedExcludingVat()` and `showVariantsInGridByDefault()`.
- Changed `CartLine::getDiscountPercentage()` return type from `int` to `float`.
- Added `CartLine::getFormattedDiscountPercentage(): float`.
- Added `LineDiscount::setCalculateExcludingVat(bool $calculateExcludingVat): void`.
- Added
  `ProductDetailRepository::findProductDetailByKey(Locale $locale, string $variantKey, bool $allowOffline = false): ProductDetail`.
- Changed `ProductDetail::fromMappedData()` signature to accept taxa, variant keys, and personalisations.
- Added methods to `ProductDetail`: `getKey()`, `getPersonalisations()`, and `getProductData()`.
- Changed `GridItem::fromMappedData()` signature to include variant keys.
- Added `MerchantOrderLine::getVariants(): array`.
- Added `ShippingProfileForCart::getData(?string $key = null, $default = null): mixed`.
- Changed `DefaultProductTaxonItem::getKey($locale)` behavior: returns `null` when the requested locale key is missing.

### Added

- Added variant key support in the domain model:
    - `VariantKey`, `VariantKeyId`, and `HasVariantKeys`
    - events `VariantKeyCreated` and `VariantKeyUpdated`
    - command `UpdateVariantKeys`
    - `ProductApplication::updateVariantKeys()`
- Added persistence and hydration support for variant keys in MySQL and in-memory repositories.
- Added product detail lookup by variant key with `findProductDetailByKey()`.
- Added personalisations and variant keys to product detail mapping.
- Added config option: `calculate_item_discounts_excluding_vat`.
- Added config option: `show_variants_in_grid_by_default`.
- Added taxa metadata to cart lines and merchant order lines for richer rendering.

### Changed

- Replaced cart variant enrichment flow with `ProductDetailRepository` (deprecated
  `VariantForCartRepository::findVariantForCart()`).
- Changed discount percentage behavior to preserve decimal precision.
- Changed VAT/rounding internals to improve total consistency.
- Changed taxon key sorting behavior to sort by locale.
- Changed taxon key fallback behavior to avoid implicit fallback for missing locale keys.
- Changed CI matrix to Laravel 11/12 and PHP 8.4/8.5; tests now run as split Unit/Acceptance/Infrastructure jobs.

### Migration and schema notes

- Added table in base migration: `trader_product_keys`.
- Updated `trader_taxa_keys` constraints in base migration (`key` length 191, `locale` length 10, unique on
  locale+taxon).
- If your project already ran prior migrations, create forward migrations in your app for equivalent schema updates.

### Deprecated

- `VariantForCartRepository::findVariantForCart()` is deprecated; use `ProductDetailRepository::findProductDetail()`.

### Fixed

- Fixed VAT allocation and cash rounding consistency in edge rounding scenarios.
- Fixed repository and test-driver parity in several product/taxon/stock paths.

## 2026-02-02 - 0.8.1

- Fixed: VAT snapshot adjustment while fetching existing carts

## 2026-02-02 - 0.8.0

- Fixed: product/variant title sorting logic
- Changed: now requires PHP 8.4 and Laravel 12

### Introducing Taxonomy & Taxon setup

A Taxon now belongs to a Taxonomy. This allows for more flexible and structured categorization of products. Available
taxonomy types are:

- property: product properties like brand, vendor, gtin, ...
- variant property: color, size, ...
- category: product categories like clothing, electronics, ...
- google_category: google product categories like apparel, electronics, ...
- tag: product tags like sale, new, ...

- Bumped: `thinktomorrow/vine` to 0.5.1
- Added: `TaxonNode::getTaxonomyId()` to retrieve the taxonomy id of a taxon.
- Added: `TaxonTreeRepository::getTreeByTaxonomyId(string $taxonomyId)` to retrieve the taxon tree by taxonomy id.
- Changed: `TaxonIdOptionsComposer::getOptions()` hernoemd naar `getTaxaAsOptions(string $taxonomyId)`.
- Changed: `TaxonIdOptionsComposer::getOptionsForMultiselect()` hernoemd naar
  `getTaxaAsOptionsForMultiselect(string $taxonomyId)`.
- Changed: `TaxonIdOptionsComposer::exclude()` hernoemd naar `excludeTaxa(array|string $excludeTaxonIds)`.
- Removed: `TaxonIdOptionsComposer::getRoots()`, `TaxonIdOptionsComposer::includeRoots()` and
  `TaxonIdOptionsComposer::include()`.

- Added: Product::getProductTaxa () and updateProductTaxa (). Also Product::getVariantProperties () as subset of the
  product taxa to allow for specific behavior around the variant properties.
- Added: Variant::getVariantTaxa () and updateVariantTaxa (), Variant::getVariantProperties () as subset of the variant
  taxa.

## 2025-06-02 - 0.7.3

- Added: vat exemption handling for international business orders.

## 2025-03-31 - 0.7.2

- Added: `OrderGridItem::isBusiness ()' method to check if the order is a business order.

## 2025-03-31 - 0.7.1

- Added: Vies vat number validation.
- Removed: Old Locale class.

## 2025-02-01 - 0.7.0

#### Vat rates removed from config

Vat rates are no longer kept in config but rather managed via admin. Only thing to determine in config is the primary
vat country.

- Removed from config: `getDefaultTaxRate()` and `getAvailableTaxRates()` methods. Use `getPrimaryVatRate()` and
  `getPrimaryVatCountry()` instead.
- Removed from laravel config file: `'default_tax_rate' => '21',` and `'tax_rates' => ['21', '6', '12']`.
- Added to laravel config file: `'primary_vat_country' => 'BE'`.

Tax is a more generic term and can be used for other types of taxes as well. The vat term is more specific to the vat of
the catalog prices. Therefore, the term `vat` is used in the codebase instead of `tax`. Tax is used in the context of
the checkout and order.

- Renamed Vat methods to better reflect its behavior. `getTaxRate` is now `getVatPercentage`, `getTaxableTotal` is now
  `getVatApplicableTotal`, `getTaxTotal` is now `getVatTotal` and `getPreciseTaxTotal` is now `getPreciseVatTotal`.

- Added two config values to the trader config file: `fallback_standard_vat_rate` and `primary_vat_country`.

## 2024-05-01 - 0.6.6

- Added: availability check for variant. `VariantLink::isVariantAvailable()`.

## 2024-05-01 - 0.6.5

- Added: Verify parsed invoice number is positive integer
- Fixed: In VineTaxonFilterTreeComposer, the subfiltering was not correctly applied. This is now fixed.

## 2024-04-25 - 0.6.4

- Changed: `ProductDetailRepository::findProductDetail` now accepts a second parameter `allowOffline` to also return
  offline variants. This defaults to false.

## 2024-01-22 - 0.6.3

- Fixed: TaxonFilterTreeComposer::getAvailableFilters () filtering improved: For type type of category taxa, only
  children of the given main taxon are returned.

## 2024-01-16 - 0.6.2

- Fixed: Taxon MultiSelect support for chief > 0.8.3

## 2023-03-23 - 0.6.1

- Added: `orderGridRepository::sortByCreatedAt` and `orderGridRepository::sortByCreatedAt`.

## 2023-03-13 - 0.6.0

- Changed: OrderState, ShippingState and PaymentState are now interfaces. Default State classes are provided out of the
  box.
- Added: stock logic
- Added: Payment method logic for add multiple payment options in checkout.
- Added: Payment Method crud application api.
- Added: Two order transitions: mark_order_as_paid and confirm_as_business. The latter allows to process a business
  order without actual payment.
- Added: AdjustLine adjuster to change line quantity, price,... per project based on the given order context.
- Added: Payment and Shipping provider id domain value via a `getProviderId` method. This is used in the project to
  handle each profile/method with proper gateway/provider handling.
- Added: state column to payment methods table. And removed unused 'active' columns. For existing projects, you can use
  the following migrations:

```php
Schema::table('trader_shipping_profiles', function (Blueprint $table) {
    $table->dropColumn('active');
});

Schema::table('trader_payment_methods', function (Blueprint $table) {
    $table->dropColumn('active');
});

Schema::table('trader_shipping_profiles', function (Blueprint $table) {
    $table->string('provider_id');
});

Schema::table('trader_payment_methods', function (Blueprint $table) {
    $table->string('provider_id');
});

Schema::table('trader_payment_methods', function (Blueprint $table) {
    $table->string('state')->default(\Thinktomorrow\Trader\Domain\Model\PaymentMethod\PaymentMethodState::online->value);
});

Schema::create('trader_order_lines', function (Blueprint $table) {
    $table->boolean('reduced_from_stock')->default(0);
});

Schema::create('trader_product_variants', function (Blueprint $table) {
        $table->integer('stock_level')->default(0);
        $table->boolean('ignore_out_of_stock')->default(true);
        $table->json('stock_data')->nullable();
});

```

- Added: TaxonFilterTreeComposer::getOnlineProductIds (string $taxonId); to collect product ids of online products.
- Fixed: Discount calculation when price calculations is set to 'include_vat_in_prices'
- Changed: TaxonFilterTreeComposer::getActiveFilters now returns filters that have online products
- Changed: LineAdded property productId renamed to variantId. This was actually already the value of the variant id.

## 2022-12-20 - 0.5.7

- Added: extra OrderState::cart_completed state which indicates that order has sufficient data for potential payment and
  fulfillment.
- Added: php8.2 support

## 2022-12-01 - 0.5.6

- Fixed: allow to show localized personalisation label

## 2022-11-17 - 0.5.5

- Added: method to the product gridItem interface `GridItem::getTaxonIds()`. to give all the associated taxon ids of
  this product item.
- Added: `CartLine::getUnitPriceAsMoney()`, `CartLine::getLinePriceAsMoney()`, `CartLine::getLinePriceAsMoney()` and
  `CartLine::getUnitPriceAsPrice`.
- Added: `MerchantOrderLine::getUnitPriceAsMoney()`, `MerchantOrderLine::getLinePriceAsMoney()`,
  `MerchantOrderLine::getLinePriceAsMoney()` and `MerchantOrderLine::getUnitPriceAsPrice`.
- Added: money methods on the MerchantOrder and Cart read model. Also includes_tax is consistently available on these
  methods.

## 2022-11-14 - 0.5.4

- Fixed: TaxonNode label and content when locale was missing returned as array.
- Added: ean as non-required, unique variant column in migration.
- Added: Now both sku and ean can be updated via domain methods `Variant::updateSku` and `Variant::updateEan`.

## 2022-11-08 - 0.5.3

- Fixed: do not record order update events when state hasn't changed.
- Added: ProductDetail::getUnitPriceAsPrice () and ProductDetail::getSalePriceAsPrice () to retrieve the original Price
  objects.

## 2022-11-07 - 0.5.2

- Fixed: localized variant option title returns full array when locale title wasn't present

## 2022-11-07 - 0.5.1

- Added: dataAsPrimitive () helper method to render data and ensure that a primitive is given, else the default is
  returned. The default data () method can also return object or array, which can cause - in case of missing
  translations - unexcepted array returns.

## 2022-11-03 - 0.5.0

First release of the trader package.
