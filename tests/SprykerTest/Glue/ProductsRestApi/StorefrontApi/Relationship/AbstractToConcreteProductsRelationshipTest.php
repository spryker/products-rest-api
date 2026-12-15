<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\ProductsRestApi\StorefrontApi\Relationship;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Api\Storefront\ConcreteProductsStorefrontResource;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\LocaleTransfer;
use Psr\Container\ContainerInterface;
use Spryker\ApiPlatform\Relationship\ApiPlatformRelationshipResolver;
use Spryker\ApiPlatform\Relationship\RelationshipAccessCheckerInterface;
use Spryker\ApiPlatform\Request\RequestAttribute;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Glue\ProductsRestApi\Api\Storefront\Mapper\ConcreteProductsResourceMapperInterface;
use Spryker\Glue\ProductsRestApi\Api\Storefront\Reader\ConcreteProductsAttributesReader;
use Spryker\Glue\ProductsRestApi\Api\Storefront\Relationship\AbstractProductsConcreteProductsRelationshipResolver;
use Spryker\Glue\ProductsRestApiExtension\Dependency\Plugin\ConcreteProductsResourceBulkExpanderPluginInterface;
use Spryker\Service\Serializer\SerializerServiceInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group ProductsRestApi
 * @group StorefrontApi
 * @group Relationship
 * @group AbstractToConcreteProductsRelationshipTest
 * Add your own group annotations below this line
 */
class AbstractToConcreteProductsRelationshipTest extends Unit
{
    protected const string LOCALE_NAME = 'en_US';

    protected const string RESOLVER_CLASS = AbstractProductsConcreteProductsRelationshipResolver::class;

    protected const int NUMBER_OF_ABSTRACT_PRODUCTS = 10;

    protected const int NUMBER_OF_CONCRETE_PRODUCTS_PER_ABSTRACT_PRODUCT = 10;

    /**
     * @var array<array<int>>
     */
    protected array $bulkExpanderCalls = [];

    /**
     * @var array<string>
     */
    protected array $storageReads = [];

    public function testIncludingConcreteProductsOfAbstractProductsLoadsAllConcreteProductsWithOneBulkCall(): void
    {
        // Arrange
        $abstractProductResources = $this->createAbstractProductResources();
        $relationshipResolver = $this->createRelationshipResolver();
        $numberOfConcreteProducts = static::NUMBER_OF_ABSTRACT_PRODUCTS * static::NUMBER_OF_CONCRETE_PRODUCTS_PER_ABSTRACT_PRODUCT;

        // Act
        $relationships = $relationshipResolver->resolveRelationships(
            'abstract-products',
            $abstractProductResources,
            ['concrete-products'],
            ['request' => $this->createRequest()],
        );

        // Assert
        $this->assertCount($numberOfConcreteProducts, $relationships['concrete-products']);
        $this->assertCount(1, $this->bulkExpanderCalls, sprintf('The bulk expander plugin was called %d times, one call is expected.', count($this->bulkExpanderCalls)));
        $this->assertCount($numberOfConcreteProducts, $this->bulkExpanderCalls[0]);
        $this->assertSame(['getBulkProductConcreteStorageDataByMapping'], $this->storageReads);
    }

    public function testIncludingConcreteProductsOfAbstractProductsKeepsTheConcreteProductsOfEachAbstractProduct(): void
    {
        // Arrange
        $relationshipResolver = $this->createRelationshipResolver();

        // Act
        $relationshipResolver->resolveRelationships(
            'abstract-products',
            $this->createAbstractProductResources(),
            ['concrete-products'],
            ['request' => $this->createRequest()],
        );

        // Assert
        $concreteProductsByAbstractSku = $relationshipResolver->getPerItemRelationshipData()[static::RESOLVER_CLASS];
        $this->assertCount(static::NUMBER_OF_ABSTRACT_PRODUCTS, $concreteProductsByAbstractSku);
        $this->assertCount(static::NUMBER_OF_CONCRETE_PRODUCTS_PER_ABSTRACT_PRODUCT, $concreteProductsByAbstractSku['abstract_0']);
    }

    public function testIncludingConcreteProductsOfAbstractProductsKeepsConcreteProductsWithNumericSkus(): void
    {
        // Arrange
        $relationshipResolver = $this->createRelationshipResolver(true);
        $numberOfConcreteProducts = static::NUMBER_OF_ABSTRACT_PRODUCTS * static::NUMBER_OF_CONCRETE_PRODUCTS_PER_ABSTRACT_PRODUCT;

        // Act
        $relationships = $relationshipResolver->resolveRelationships(
            'abstract-products',
            $this->createAbstractProductResources(true),
            ['concrete-products'],
            ['request' => $this->createRequest()],
        );

        // Assert
        $this->assertCount($numberOfConcreteProducts, $relationships['concrete-products']);
        $this->assertCount(1, $this->bulkExpanderCalls);
        $this->assertCount($numberOfConcreteProducts, $this->bulkExpanderCalls[0]);
    }

    /**
     * @return array<object{sku: string, concreteProductSkus: array<int|string>}>
     */
    protected function createAbstractProductResources(bool $hasNumericSkus = false): array
    {
        $abstractProductResources = [];

        for ($abstractIndex = 0; $abstractIndex < static::NUMBER_OF_ABSTRACT_PRODUCTS; $abstractIndex++) {
            $concreteProductSkus = [];

            for ($concreteIndex = 0; $concreteIndex < static::NUMBER_OF_CONCRETE_PRODUCTS_PER_ABSTRACT_PRODUCT; $concreteIndex++) {
                $concreteProductSkus[] = $hasNumericSkus
                    ? (($abstractIndex + 1) * 1000 + $concreteIndex)
                    : sprintf('sku_%d_%d', $abstractIndex, $concreteIndex);
            }

            $abstractProductResources[] = (object)['sku' => sprintf('abstract_%d', $abstractIndex), 'concreteProductSkus' => $concreteProductSkus];
        }

        return $abstractProductResources;
    }

    protected function createRequest(): Request
    {
        $request = new Request();
        $request->attributes->set(RequestAttribute::LOCALE_TRANSFER, (new LocaleTransfer())->setLocaleName(static::LOCALE_NAME));

        return $request;
    }

    protected function createRelationshipResolver(bool $hasNumericSkus = false): ApiPlatformRelationshipResolver
    {
        $resolver = new AbstractProductsConcreteProductsRelationshipResolver(
            $this->createReader($hasNumericSkus),
            Stub::makeEmpty(ConcreteProductsResourceMapperInterface::class, [
                'mapConcreteProductsRestAttributesTransferToResourceData' => [],
            ]),
            Stub::makeEmpty(SerializerServiceInterface::class, [
                'denormalize' => fn (): ConcreteProductsStorefrontResource => new ConcreteProductsStorefrontResource(),
            ]),
        );

        $resolverLocator = Stub::makeEmpty(ContainerInterface::class, [
            'has' => true,
            'get' => $resolver,
        ]);

        // The configuration is the one of `resources/api/storefront/abstract-products.resource.yml` (relationship `concrete-products`).
        $relationships = [
            'abstract-products.concrete-products' => [
                'relationship_name' => 'concrete-products',
                'target_resource_type' => 'concrete-products',
                'resolver_class' => static::RESOLVER_CLASS,
                'uri_variable_mappings' => ['concreteProductSkus' => 'sku'],
            ],
        ];

        return new ApiPlatformRelationshipResolver(
            $relationships,
            Stub::makeEmpty(ContainerInterface::class),
            $resolverLocator,
            Stub::makeEmpty(ContainerInterface::class),
            Stub::makeEmpty(RelationshipAccessCheckerInterface::class, ['isGranted' => true]),
        );
    }

    protected function createReader(bool $hasNumericSkus = false): ConcreteProductsAttributesReader
    {
        $productsDataBySku = [];
        $idProductConcrete = 1000;

        foreach ($this->createAbstractProductResources($hasNumericSkus) as $abstractProductResource) {
            foreach ($abstractProductResource->concreteProductSkus as $sku) {
                $productsDataBySku[$sku] = ['id_product_concrete' => $idProductConcrete++, 'sku' => (string)$sku, 'attributes' => []];
            }
        }

        $productStorageClientStub = Stub::makeEmpty(ProductStorageClientInterface::class, [
            'getBulkProductConcreteStorageDataByMapping' => function (string $mappingType, array $skus) use ($productsDataBySku): array {
                $this->storageReads[] = 'getBulkProductConcreteStorageDataByMapping';

                return array_values(array_intersect_key($productsDataBySku, array_flip($skus)));
            },
            'findProductConcreteStorageDataByMapping' => function (string $mappingType, string $sku) use ($productsDataBySku): ?array {
                $this->storageReads[] = 'findProductConcreteStorageDataByMapping';

                return $productsDataBySku[$sku] ?? null;
            },
        ]);

        $bulkExpanderPlugin = new class ($this->bulkExpanderCalls) implements ConcreteProductsResourceBulkExpanderPluginInterface {
            /**
             * @param array<array<int>> $calls
             */
            public function __construct(protected array &$calls)
            {
            }

            public function expand(array $concreteProductsRestAttributesTransfers, ?CustomerTransfer $customerTransfer): array
            {
                $this->calls[] = array_keys($concreteProductsRestAttributesTransfers);

                return $concreteProductsRestAttributesTransfers;
            }
        };

        return new ConcreteProductsAttributesReader(
            $productStorageClientStub,
            Stub::makeEmpty(GlossaryStorageClientInterface::class),
            new RequestStack(),
            [],
            [$bulkExpanderPlugin],
        );
    }
}
