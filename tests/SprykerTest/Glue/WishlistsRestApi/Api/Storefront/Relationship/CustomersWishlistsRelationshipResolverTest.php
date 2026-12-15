<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\WishlistsRestApi\Api\Storefront\Relationship;

use Codeception\Test\Unit;
use Generated\Api\Storefront\CustomersStorefrontResource;
use Generated\Api\Storefront\WishlistsStorefrontResource;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\WishlistCollectionTransfer;
use Generated\Shared\Transfer\WishlistTransfer;
use Spryker\ApiPlatform\Request\RequestAttribute;
use Spryker\Client\Wishlist\WishlistClientInterface;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Mapper\WishlistsResourceMapper;
use Spryker\Glue\WishlistsRestApi\Api\Storefront\Relationship\CustomersWishlistsRelationshipResolver;
use Spryker\Service\Serializer\SerializerServiceInterface;
use SprykerTest\Glue\WishlistsRestApi\WishlistsRestApiApiTester;
use Symfony\Component\HttpFoundation\Request;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group WishlistsRestApi
 * @group Api
 * @group Storefront
 * @group Relationship
 * @group CustomersWishlistsRelationshipResolverTest
 * Add your own group annotations below this line
 */
class CustomersWishlistsRelationshipResolverTest extends Unit
{
    protected const string CUSTOMER_REFERENCE_AUTHENTICATED = 'DE--1';

    protected const string CUSTOMER_REFERENCE_COLLEAGUE = 'DE--2';

    protected const string WISHLIST_NAME = 'My wishlist';

    protected WishlistsRestApiApiTester $tester;

    public function testGivenParentIsTheAuthenticatedCustomerWhenResolvingThenTheirWishlistsAreReturned(): void
    {
        // Arrange
        $resolver = $this->createResolver($this->createWishlistClientMock(static::CUSTOMER_REFERENCE_AUTHENTICATED));
        $context = ['request' => $this->createRequest(static::CUSTOMER_REFERENCE_AUTHENTICATED)];

        // Act
        $wishlistResources = $resolver->resolve([$this->createCustomerResource(static::CUSTOMER_REFERENCE_AUTHENTICATED)], $context);

        // Assert
        $this->assertCount(1, $wishlistResources);
        $this->assertInstanceOf(WishlistsStorefrontResource::class, $wishlistResources[0]);
        $this->assertSame(static::WISHLIST_NAME, $wishlistResources[0]->name);
    }

    public function testGivenParentIsAnotherCustomerWhenResolvingThenNoWishlistsAreReturned(): void
    {
        // Arrange
        $resolver = $this->createResolver($this->createWishlistClientMock(null));
        $context = ['request' => $this->createRequest(static::CUSTOMER_REFERENCE_AUTHENTICATED)];

        // Act
        $wishlistResources = $resolver->resolve([$this->createCustomerResource(static::CUSTOMER_REFERENCE_COLLEAGUE)], $context);

        // Assert
        $this->assertSame([], $wishlistResources);
    }

    public function testGivenAuthenticatedCustomerAndColleagueAsParentsWhenResolvingThenOnlyOwnWishlistsAreReturned(): void
    {
        // Arrange
        $resolver = $this->createResolver($this->createWishlistClientMock(static::CUSTOMER_REFERENCE_AUTHENTICATED));
        $context = ['request' => $this->createRequest(static::CUSTOMER_REFERENCE_AUTHENTICATED)];
        $parentResources = [
            $this->createCustomerResource(static::CUSTOMER_REFERENCE_COLLEAGUE),
            $this->createCustomerResource(static::CUSTOMER_REFERENCE_AUTHENTICATED),
        ];

        // Act
        $wishlistResources = $resolver->resolve($parentResources, $context);

        // Assert
        $this->assertCount(1, $wishlistResources);
    }

    public function testGivenNoAuthenticatedCustomerWhenResolvingThenNoWishlistsAreReturned(): void
    {
        // Arrange
        $resolver = $this->createResolver($this->createWishlistClientMock(null));
        $context = ['request' => new Request()];

        // Act
        $wishlistResources = $resolver->resolve([$this->createCustomerResource(static::CUSTOMER_REFERENCE_AUTHENTICATED)], $context);

        // Assert
        $this->assertSame([], $wishlistResources);
    }

    protected function createResolver(WishlistClientInterface $wishlistClient): CustomersWishlistsRelationshipResolver
    {
        return new CustomersWishlistsRelationshipResolver(
            $wishlistClient,
            new WishlistsResourceMapper($this->createMock(SerializerServiceInterface::class)),
        );
    }

    protected function createWishlistClientMock(?string $expectedCustomerReference): WishlistClientInterface
    {
        $wishlistClient = $this->createMock(WishlistClientInterface::class);

        if ($expectedCustomerReference === null) {
            $wishlistClient->expects($this->never())->method('getWishlistCollection');

            return $wishlistClient;
        }

        $wishlistClient->expects($this->once())
            ->method('getWishlistCollection')
            ->with($this->callback(
                fn (CustomerTransfer $customerTransfer): bool => $customerTransfer->getCustomerReference() === $expectedCustomerReference,
            ))
            ->willReturn((new WishlistCollectionTransfer())->addWishlist(
                (new WishlistTransfer())->setName(static::WISHLIST_NAME),
            ));

        return $wishlistClient;
    }

    protected function createRequest(string $authenticatedCustomerReference): Request
    {
        $request = new Request();
        $request->attributes->set(
            RequestAttribute::CUSTOMER_TRANSFER,
            (new CustomerTransfer())->setCustomerReference($authenticatedCustomerReference),
        );

        return $request;
    }

    protected function createCustomerResource(string $customerReference): CustomersStorefrontResource
    {
        $customerResource = new CustomersStorefrontResource();
        $customerResource->customerReference = $customerReference;

        return $customerResource;
    }
}
