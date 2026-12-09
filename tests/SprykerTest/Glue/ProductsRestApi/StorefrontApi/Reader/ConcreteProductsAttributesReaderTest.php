<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\ProductsRestApi\StorefrontApi\Reader;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\ApiPlatform\Request\RequestAttribute;
use Spryker\Client\GlossaryStorage\GlossaryStorageClientInterface;
use Spryker\Client\ProductStorage\ProductStorageClientInterface;
use Spryker\Glue\ProductsRestApi\Api\Storefront\Reader\ConcreteProductsAttributesReader;
use Spryker\Glue\ProductsRestApiExtension\Dependency\Plugin\ConcreteProductsResourceBulkExpanderPluginInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group ProductsRestApi
 * @group StorefrontApi
 * @group Reader
 * @group ConcreteProductsAttributesReaderTest
 * Add your own group annotations below this line
 */
class ConcreteProductsAttributesReaderTest extends Unit
{
    protected const string LOCALE_NAME = 'en_US';

    protected const int ID_PRODUCT_CONCRETE_FIRST = 101;

    protected const int ID_PRODUCT_CONCRETE_SECOND = 102;

    protected const string SKU_FIRST = '101_1';

    protected const string SKU_SECOND = '102_1';

    protected const string ITEM_NUMBER = 'ACME-1001';

    protected const string CUSTOMER_REFERENCE = 'DE--15';

    /**
     * @var array<array<int>>
     */
    protected array $bulkExpanderCalls = [];

    /**
     * @var array<string|null>
     */
    protected array $bulkExpanderCustomerReferences = [];

    /**
     * @var array<\Generated\Shared\Transfer\CustomerTransfer|null>
     */
    protected array $bulkExpanderCustomers = [];

    public function testFindBulkConcreteProductAttributesByIdsExpandsAllConcreteProductsWithOneCallOfABulkExpanderPlugin(): void
    {
        // Arrange
        $reader = $this->createReader();

        // Act
        $concreteProductsRestAttributesTransfers = $reader->findBulkConcreteProductAttributesByIds([static::ID_PRODUCT_CONCRETE_FIRST, static::ID_PRODUCT_CONCRETE_SECOND], static::LOCALE_NAME);

        // Assert
        $this->assertSame([[static::ID_PRODUCT_CONCRETE_FIRST, static::ID_PRODUCT_CONCRETE_SECOND]], $this->bulkExpanderCalls);
        $this->assertSame(static::ITEM_NUMBER, $concreteProductsRestAttributesTransfers[static::ID_PRODUCT_CONCRETE_FIRST]->getCustomerItemNumber());
    }

    public function testGetBulkConcreteProductAttributesBySkusExpandsAllConcreteProductsWithOneCallOfABulkExpanderPlugin(): void
    {
        // Arrange
        $reader = $this->createReader();

        // Act
        $concreteProductsRestAttributesTransfers = $reader->getBulkConcreteProductAttributesBySkus([static::SKU_FIRST, static::SKU_SECOND], static::LOCALE_NAME);

        // Assert
        $this->assertSame([[static::ID_PRODUCT_CONCRETE_FIRST, static::ID_PRODUCT_CONCRETE_SECOND]], $this->bulkExpanderCalls);
        $this->assertSame(static::ITEM_NUMBER, $concreteProductsRestAttributesTransfers[static::SKU_FIRST]->getCustomerItemNumber());
    }

    public function testFindConcreteProductAttributesExpandsTheConcreteProductWithABulkExpanderPlugin(): void
    {
        // Arrange
        $reader = $this->createReader();

        // Act
        $concreteProductsRestAttributesTransfer = $reader->findConcreteProductAttributes(static::SKU_FIRST, static::LOCALE_NAME);

        // Assert
        $this->assertSame([[static::ID_PRODUCT_CONCRETE_FIRST]], $this->bulkExpanderCalls);
        $this->assertSame(static::ITEM_NUMBER, $concreteProductsRestAttributesTransfer?->getCustomerItemNumber());
    }

    public function testFindBulkConcreteProductAttributesByIdsGivesTheCustomerOfTheRequestToABulkExpanderPlugin(): void
    {
        // Arrange
        $reader = $this->createReader();

        // Act
        $reader->findBulkConcreteProductAttributesByIds([static::ID_PRODUCT_CONCRETE_FIRST], static::LOCALE_NAME);

        // Assert
        $this->assertSame([static::CUSTOMER_REFERENCE], $this->bulkExpanderCustomerReferences);
    }

    public function testFindBulkConcreteProductAttributesByIdsGivesNoCustomerToABulkExpanderPluginForAGuest(): void
    {
        // Arrange
        $reader = $this->createReader(true);

        // Act
        $concreteProductsRestAttributesTransfers = $reader->findBulkConcreteProductAttributesByIds([static::ID_PRODUCT_CONCRETE_FIRST], static::LOCALE_NAME);

        // Assert
        $this->assertSame([null], $this->bulkExpanderCustomers);
        $this->assertCount(1, $concreteProductsRestAttributesTransfers);
    }

    public function testGetBulkConcreteProductAttributesBySkusSkipsStorageDataWithoutSkuOrIdProductConcrete(): void
    {
        // Arrange
        $reader = $this->createReader(false, [
            ['id_product_concrete' => static::ID_PRODUCT_CONCRETE_FIRST, 'sku' => static::SKU_FIRST, 'attributes' => []],
            ['id_product_concrete' => static::ID_PRODUCT_CONCRETE_SECOND, 'attributes' => []],
            ['sku' => static::SKU_SECOND, 'attributes' => []],
        ]);

        // Act
        $concreteProductsRestAttributesTransfers = $reader->getBulkConcreteProductAttributesBySkus([static::SKU_FIRST, static::SKU_SECOND], static::LOCALE_NAME);

        // Assert
        $this->assertSame([static::SKU_FIRST], array_keys($concreteProductsRestAttributesTransfers));
        $this->assertSame([[static::ID_PRODUCT_CONCRETE_FIRST]], $this->bulkExpanderCalls);
    }

    public function testFindConcreteProductAttributesDoesNotCallABulkExpanderPluginWithoutIdProductConcrete(): void
    {
        // Arrange
        $reader = $this->createReader(false, [['sku' => static::SKU_FIRST, 'attributes' => []]]);

        // Act
        $concreteProductsRestAttributesTransfer = $reader->findConcreteProductAttributes(static::SKU_FIRST, static::LOCALE_NAME);

        // Assert
        $this->assertNotNull($concreteProductsRestAttributesTransfer);
        $this->assertSame([], $this->bulkExpanderCalls);
    }

    /**
     * @param array<int, array<string, mixed>>|null $productsData
     */
    protected function createReader(bool $isGuest = false, ?array $productsData = null): ConcreteProductsAttributesReader
    {
        $productsData ??= [
            ['id_product_concrete' => static::ID_PRODUCT_CONCRETE_FIRST, 'sku' => static::SKU_FIRST, 'attributes' => []],
            ['id_product_concrete' => static::ID_PRODUCT_CONCRETE_SECOND, 'sku' => static::SKU_SECOND, 'attributes' => []],
        ];
        $productStorageClientStub = Stub::makeEmpty(ProductStorageClientInterface::class, [
            'getBulkProductConcreteStorageData' => $productsData,
            'getBulkProductConcreteStorageDataByMapping' => $productsData,
            'findProductConcreteStorageDataByMapping' => $productsData[0],
        ]);
        $bulkExpanderPlugin = new class ($this->bulkExpanderCalls, $this->bulkExpanderCustomerReferences, $this->bulkExpanderCustomers) implements ConcreteProductsResourceBulkExpanderPluginInterface {
            /**
             * @param array<array<int>> $calls
             * @param array<string|null> $customerReferences
             * @param array<\Generated\Shared\Transfer\CustomerTransfer|null> $customers
             */
            public function __construct(protected array &$calls, protected array &$customerReferences, protected array &$customers)
            {
            }

            public function expand(array $concreteProductsRestAttributesTransfers, ?CustomerTransfer $customerTransfer): array
            {
                $this->calls[] = array_keys($concreteProductsRestAttributesTransfers);
                $this->customerReferences[] = $customerTransfer?->getCustomerReference();
                $this->customers[] = $customerTransfer;

                foreach ($concreteProductsRestAttributesTransfers as $concreteProductsRestAttributesTransfer) {
                    $concreteProductsRestAttributesTransfer->setCustomerItemNumber('ACME-1001');
                }

                return $concreteProductsRestAttributesTransfers;
            }
        };

        $request = new Request();

        if (!$isGuest) {
            $request->attributes->set(RequestAttribute::CUSTOMER_TRANSFER, (new CustomerTransfer())->setCustomerReference(static::CUSTOMER_REFERENCE));
        }

        $requestStack = new RequestStack();
        $requestStack->push($request);

        return new ConcreteProductsAttributesReader(
            $productStorageClientStub,
            Stub::makeEmpty(GlossaryStorageClientInterface::class),
            $requestStack,
            [],
            [$bulkExpanderPlugin],
        );
    }
}
