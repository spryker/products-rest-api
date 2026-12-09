<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\ProductsRestApi\Api\Storefront\Reader;

use Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\ApiPlatform\Request\RequestAttribute;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResource;
use Spryker\Glue\GlueApplication\Rest\Request\Data\Metadata;
use Spryker\Glue\GlueApplication\Rest\Request\Data\RestRequest;
use Spryker\Glue\GlueApplication\Rest\Request\Data\RestRequestInterface;
use Spryker\Glue\ProductsRestApi\ProductsRestApiConfig;
use Spryker\Service\Container\Attributes\Plugins;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class ConcreteProductsAttributesReader implements ConcreteProductsAttributesReaderInterface
{
    protected const string MAPPING_TYPE_SKU = 'sku';

    protected const string KEY_ID_PRODUCT_ABSTRACT = 'id_product_abstract';

    protected const string KEY_ID_PRODUCT_CONCRETE = 'id_product_concrete';

    protected const string KEY_SKU = 'sku';

    protected const string GLOSSARY_PRODUCT_ATTRIBUTE_NAME_KEY_PREFIX = 'product.attribute.';

    /**
     * @param array<\Spryker\Glue\ProductsRestApiExtension\Dependency\Plugin\ConcreteProductsResourceExpanderPluginInterface> $concreteProductsResourceExpanderPlugins
     * @param array<\Spryker\Glue\ProductsRestApiExtension\Dependency\Plugin\ConcreteProductsResourceBulkExpanderPluginInterface> $concreteProductsResourceBulkExpanderPlugins
     */
    public function __construct(
        protected ProductStorageClientInterface $productStorageClient,
        protected GlossaryStorageClientInterface $glossaryStorageClient,
        protected RequestStack $requestStack,
        #[Plugins(dependencyProviderMethod: 'getConcreteProductsResourceExpanderPlugins')]
        protected array $concreteProductsResourceExpanderPlugins = [],
        #[Plugins(dependencyProviderMethod: 'getConcreteProductsResourceBulkExpanderPlugins')]
        protected array $concreteProductsResourceBulkExpanderPlugins = [],
    ) {
    }

    /**
     * @param array<int> $concreteProductIds
     *
     * @return array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    public function findBulkConcreteProductAttributesByIds(array $concreteProductIds, string $localeName): array
    {
        $bulkProductData = $this->productStorageClient->getBulkProductConcreteStorageData($concreteProductIds, $localeName);

        if ($bulkProductData === []) {
            return [];
        }

        $indexedProductData = [];

        foreach ($bulkProductData as $productData) {
            $idProductConcrete = $productData[static::KEY_ID_PRODUCT_CONCRETE] ?? null;

            if ($idProductConcrete === null) {
                continue;
            }

            $indexedProductData[(int)$idProductConcrete] = $productData;
        }

        $concreteProductsRestAttributesTransfers = [];

        foreach ($concreteProductIds as $concreteProductId) {
            if (!isset($indexedProductData[$concreteProductId])) {
                continue;
            }

            $concreteProductsRestAttributesTransfers[$concreteProductId] = $this->mapStorageDataToTransfer($indexedProductData[$concreteProductId], $localeName);
        }

        return $this->expandWithBulkPlugins($this->addBulkAttributeTranslations($concreteProductsRestAttributesTransfers, $localeName));
    }

    /**
     * @param array<string> $skus
     *
     * @return array<string, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    public function getBulkConcreteProductAttributesBySkus(array $skus, string $localeName): array
    {
        if ($skus === []) {
            return [];
        }

        $bulkProductData = $this->productStorageClient->getBulkProductConcreteStorageDataByMapping(
            static::MAPPING_TYPE_SKU,
            $skus,
            $localeName,
        );

        $transfersByIdProductConcrete = [];
        $skusByIdProductConcrete = [];

        foreach ($bulkProductData as $productData) {
            $sku = $productData[static::KEY_SKU] ?? null;
            $idProductConcrete = $productData[static::KEY_ID_PRODUCT_CONCRETE] ?? null;

            if ($sku === null || $idProductConcrete === null) {
                continue;
            }

            $concreteProductsRestAttributesTransfer = $this->mapStorageDataToTransfer($productData, $localeName);
            $transfersByIdProductConcrete[(int)$idProductConcrete] = $this->addAttributeTranslations($concreteProductsRestAttributesTransfer, $localeName);
            $skusByIdProductConcrete[(int)$idProductConcrete] = (string)$sku;
        }

        $concreteProductsRestAttributesTransfersIndexedBySku = [];

        foreach ($this->expandWithBulkPlugins($transfersByIdProductConcrete) as $idProductConcrete => $concreteProductsRestAttributesTransfer) {
            $concreteProductsRestAttributesTransfersIndexedBySku[$skusByIdProductConcrete[$idProductConcrete]] = $concreteProductsRestAttributesTransfer;
        }

        return $concreteProductsRestAttributesTransfersIndexedBySku;
    }

    public function findConcreteProductAttributes(string $sku, string $localeName): ?ConcreteProductsRestAttributesTransfer
    {
        $productConcreteData = $this->productStorageClient->findProductConcreteStorageDataByMapping(
            static::MAPPING_TYPE_SKU,
            $sku,
            $localeName,
        );

        if ($productConcreteData === null) {
            return null;
        }

        $concreteProductsRestAttributesTransfer = $this->addAttributeTranslations($this->mapStorageDataToTransfer($productConcreteData, $localeName), $localeName);
        $idProductConcrete = (int)($productConcreteData[static::KEY_ID_PRODUCT_CONCRETE] ?? 0);

        if ($idProductConcrete === 0) {
            return $concreteProductsRestAttributesTransfer;
        }

        return $this->expandWithBulkPlugins([$idProductConcrete => $concreteProductsRestAttributesTransfer])[$idProductConcrete] ?? $concreteProductsRestAttributesTransfer;
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer> $concreteProductsRestAttributesTransfers
     *
     * @return array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    protected function expandWithBulkPlugins(array $concreteProductsRestAttributesTransfers): array
    {
        if ($concreteProductsRestAttributesTransfers === []) {
            return $concreteProductsRestAttributesTransfers;
        }

        $customerTransfer = $this->findCustomerOfRequest();

        foreach ($this->concreteProductsResourceBulkExpanderPlugins as $concreteProductsResourceBulkExpanderPlugin) {
            $concreteProductsRestAttributesTransfers = $concreteProductsResourceBulkExpanderPlugin->expand($concreteProductsRestAttributesTransfers, $customerTransfer);
        }

        return $concreteProductsRestAttributesTransfers;
    }

    protected function findCustomerOfRequest(): ?CustomerTransfer
    {
        $customerTransfer = $this->requestStack->getCurrentRequest()?->attributes->get(RequestAttribute::CUSTOMER_TRANSFER);

        return $customerTransfer instanceof CustomerTransfer ? $customerTransfer : null;
    }

    /**
     * @param array<string, mixed> $productConcreteData
     */
    protected function mapStorageDataToTransfer(array $productConcreteData, string $localeName): ConcreteProductsRestAttributesTransfer
    {
        $concreteProductsRestAttributesTransfer = (new ConcreteProductsRestAttributesTransfer())->fromArray($productConcreteData, true);
        $concreteProductsRestAttributesTransfer = $this->enrichProductAbstractSku($concreteProductsRestAttributesTransfer, $productConcreteData, $localeName);

        return $this->expandWithPlugins($concreteProductsRestAttributesTransfer, $productConcreteData, $localeName);
    }

    /**
     * Invokes legacy `ConcreteProductsResourceExpanderPluginInterface` implementations (reviews,
     * labels, discontinued, configurations, multi-select attributes, etc.) via a fabricated
     * RestRequest carrying only the locale. All current core implementations of this plugin
     * interface read `$restRequest->getMetadata()->getLocale()` at most.
     *
     * @param array<string, mixed> $productConcreteData
     */
    protected function expandWithPlugins(
        ConcreteProductsRestAttributesTransfer $concreteProductsRestAttributesTransfer,
        array $productConcreteData,
        string $localeName
    ): ConcreteProductsRestAttributesTransfer {
        $idProductConcrete = (int)($productConcreteData[static::KEY_ID_PRODUCT_CONCRETE] ?? 0);

        if ($idProductConcrete === 0) {
            return $concreteProductsRestAttributesTransfer;
        }

        $restRequest = $this->buildMinimalRestRequest($localeName);

        foreach ($this->concreteProductsResourceExpanderPlugins as $plugin) {
            $concreteProductsRestAttributesTransfer = $plugin->expand($concreteProductsRestAttributesTransfer, $idProductConcrete, $restRequest);
        }

        return $concreteProductsRestAttributesTransfer;
    }

    protected function buildMinimalRestRequest(string $localeName): RestRequestInterface
    {
        $metadata = new Metadata(
            acceptFormat: '',
            contentTypeFormat: '',
            method: Request::METHOD_GET,
            locale: $localeName,
            isProtected: false,
        );

        return new RestRequest(
            resource: new RestResource(ProductsRestApiConfig::RESOURCE_CONCRETE_PRODUCTS),
            httpRequest: new Request(),
            metadata: $metadata,
            filters: [],
            sort: [],
            page: null,
            routeContext: [],
            parentResources: [],
            include: [],
            fields: [],
            excludeRelationship: false,
        );
    }

    /**
     * Concrete storage data carries `id_product_abstract` but not `product_abstract_sku`.
     * Resolve the abstract SKU by loading the abstract storage record by id.
     *
     * @param array<string, mixed> $productConcreteData
     */
    protected function enrichProductAbstractSku(
        ConcreteProductsRestAttributesTransfer $concreteProductsRestAttributesTransfer,
        array $productConcreteData,
        string $localeName
    ): ConcreteProductsRestAttributesTransfer {
        if ($concreteProductsRestAttributesTransfer->getProductAbstractSku() !== null) {
            return $concreteProductsRestAttributesTransfer;
        }

        $idProductAbstract = $productConcreteData[static::KEY_ID_PRODUCT_ABSTRACT] ?? null;

        if ($idProductAbstract === null) {
            return $concreteProductsRestAttributesTransfer;
        }

        $abstractData = $this->productStorageClient->findProductAbstractStorageData(
            (int)$idProductAbstract,
            $localeName,
        );

        if ($abstractData === null) {
            return $concreteProductsRestAttributesTransfer;
        }

        return $concreteProductsRestAttributesTransfer->setProductAbstractSku($abstractData[static::KEY_SKU] ?? null);
    }

    /**
     * @param array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer> $concreteProductsRestAttributesTransfers
     *
     * @return array<int, \Generated\Shared\Transfer\ConcreteProductsRestAttributesTransfer>
     */
    protected function addBulkAttributeTranslations(array $concreteProductsRestAttributesTransfers, string $localeName): array
    {
        $glossaryKeyToAttributeKey = [];

        foreach ($concreteProductsRestAttributesTransfers as $concreteProductsRestAttributesTransfer) {
            foreach (array_keys($concreteProductsRestAttributesTransfer->getAttributes()) as $attributeKey) {
                $glossaryKey = static::GLOSSARY_PRODUCT_ATTRIBUTE_NAME_KEY_PREFIX . $attributeKey;
                $glossaryKeyToAttributeKey[$glossaryKey] = $attributeKey;
            }
        }

        if ($glossaryKeyToAttributeKey === []) {
            return $concreteProductsRestAttributesTransfers;
        }

        $translations = $this->glossaryStorageClient->translateBulk(array_keys($glossaryKeyToAttributeKey), $localeName);

        foreach ($concreteProductsRestAttributesTransfers as $id => $concreteProductsRestAttributesTransfer) {
            $attributeNames = [];

            foreach (array_keys($concreteProductsRestAttributesTransfer->getAttributes()) as $attributeKey) {
                $glossaryKey = static::GLOSSARY_PRODUCT_ATTRIBUTE_NAME_KEY_PREFIX . $attributeKey;
                $attributeNames[$attributeKey] = $translations[$glossaryKey] ?? $attributeKey;
            }

            $concreteProductsRestAttributesTransfers[$id] = $concreteProductsRestAttributesTransfer->setAttributeNames($attributeNames);
        }

        return $concreteProductsRestAttributesTransfers;
    }

    protected function addAttributeTranslations(
        ConcreteProductsRestAttributesTransfer $concreteProductsRestAttributesTransfer,
        string $localeName
    ): ConcreteProductsRestAttributesTransfer {
        $attributeNames = [];

        foreach ($concreteProductsRestAttributesTransfer->getAttributes() as $key => $value) {
            $attributeNames[$key] = $this->glossaryStorageClient->translate(
                static::GLOSSARY_PRODUCT_ATTRIBUTE_NAME_KEY_PREFIX . $key,
                $localeName,
            );
        }

        return $concreteProductsRestAttributesTransfer->setAttributeNames($attributeNames);
    }
}
