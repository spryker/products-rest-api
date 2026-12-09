<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\ProductsRestApi\Api\Storefront\Relationship;

class AbstractProductsConcreteProductsRelationshipResolver extends ConcreteProductsRelationshipResolver
{
    protected const string PROPERTY_ABSTRACT_SKU = 'sku';

    protected const string PROPERTY_CONCRETE_PRODUCT_SKUS = 'concreteProductSkus';

    /**
     * @param array<object> $parentResources
     * @param array<string, mixed> $context
     *
     * @return array<string, array<object>>
     */
    public function resolvePerItem(array $parentResources, array $context): array
    {
        $this->parentResources = $parentResources;
        $this->context = $context;

        $concreteProductSkusByAbstractSku = $this->indexConcreteProductSkusByAbstractSku($parentResources);

        if ($concreteProductSkusByAbstractSku === []) {
            return [];
        }

        $concreteProductsRestAttributesTransfersIndexedBySku = $this->concreteProductsAttributesReader->getBulkConcreteProductAttributesBySkus(
            array_values(array_unique(array_merge(...array_values($concreteProductSkusByAbstractSku)))),
            $this->getLocale()->getLocaleName() ?? '',
        );

        $concreteProductResourcesIndexedBySku = [];
        $concreteProductResourcesByAbstractSku = [];

        foreach ($concreteProductSkusByAbstractSku as $abstractSku => $concreteProductSkus) {
            $concreteProductResourcesByAbstractSku[$abstractSku] = [];

            foreach ($concreteProductSkus as $concreteProductSku) {
                if (!isset($concreteProductsRestAttributesTransfersIndexedBySku[$concreteProductSku])) {
                    continue;
                }

                $concreteProductResourcesIndexedBySku[$concreteProductSku] ??= $this->mapTransferToResource($concreteProductsRestAttributesTransfersIndexedBySku[$concreteProductSku]);
                $concreteProductResourcesByAbstractSku[$abstractSku][] = $concreteProductResourcesIndexedBySku[$concreteProductSku];
            }
        }

        return $concreteProductResourcesByAbstractSku;
    }

    /**
     * @param array<object> $parentResources
     *
     * @return array<string, array<string>>
     */
    protected function indexConcreteProductSkusByAbstractSku(array $parentResources): array
    {
        $concreteProductSkusByAbstractSku = [];

        foreach ($parentResources as $parentResource) {
            $abstractSku = $parentResource->{static::PROPERTY_ABSTRACT_SKU} ?? null;
            $concreteProductSkus = $parentResource->{static::PROPERTY_CONCRETE_PRODUCT_SKUS} ?? null;

            if (!is_string($abstractSku) || !is_array($concreteProductSkus)) {
                continue;
            }

            $concreteProductSkusByAbstractSku[$abstractSku] = array_values(array_map('strval', array_filter($concreteProductSkus, 'is_scalar')));
        }

        return array_filter($concreteProductSkusByAbstractSku);
    }
}
