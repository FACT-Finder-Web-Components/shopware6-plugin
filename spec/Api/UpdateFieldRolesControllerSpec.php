<?php

declare(strict_types=1);

namespace spec\Omikron\FactFinder\Shopware6\Api;

use Omikron\FactFinder\Shopware6\Config\Communication;
use Omikron\FactFinder\Shopware6\Config\FieldRolesInterface;
use PhpSpec\ObjectBehavior;
use PHPUnit\Framework\Assert;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UpdateFieldRolesControllerSpec extends ObjectBehavior
{
    public function let(
        FieldRolesInterface $fieldRolesService,
        Communication $communication,
        EntityRepository $channelRepository,
        LoggerInterface $factfinderLogger,
    ): void {
        $this->beConstructedWith(
            $fieldRolesService,
            $communication,
            $channelRepository,
            $factfinderLogger
        );
    }

    public function it_updates_configured_sales_channels_and_skips_unconfigured_ones(
        FieldRolesInterface $fieldRolesService,
        Communication $communication,
        EntityRepository $channelRepository,
        EntitySearchResult $searchResult,
    ): void {
        $storefront = new SalesChannelEntity();
        $storefront->setUniqueIdentifier('sc-storefront');
        $storefront->setId('sc-storefront');

        $headless = new SalesChannelEntity();
        $headless->setUniqueIdentifier('sc-headless');
        $headless->setId('sc-headless');

        $searchResult->getEntities()->willReturn(new EntityCollection([$storefront, $headless]));
        $channelRepository->search(Argument::type(Criteria::class), Argument::type(Context::class))
            ->willReturn($searchResult);

        $communication->getChannel('sc-storefront')->willReturn('GENERAL');
        $communication->getChannel('sc-headless')->willReturn('');

        $roles = ['price' => 'Price', 'productNumber' => 'ProductNumber'];
        $fieldRolesService->getRoles('sc-storefront')->willReturn($roles);
        $fieldRolesService->update($roles, 'sc-storefront')->shouldBeCalled();
        $fieldRolesService->getRoles('sc-headless')->shouldNotBeCalled();
        $fieldRolesService->update(Argument::any(), 'sc-headless')->shouldNotBeCalled();

        $response = $this->execute(Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(JsonResponse::class);
        Assert::assertSame(Response::HTTP_OK, $response->getWrappedObject()->getStatusCode());
    }

    public function it_returns_bad_request_and_does_not_overwrite_config_when_fetching_roles_fails(
        FieldRolesInterface $fieldRolesService,
        Communication $communication,
        EntityRepository $channelRepository,
        LoggerInterface $factfinderLogger,
        EntitySearchResult $searchResult,
    ): void {
        $storefront = new SalesChannelEntity();
        $storefront->setUniqueIdentifier('sc-storefront');
        $storefront->setId('sc-storefront');

        $searchResult->getEntities()->willReturn(new EntityCollection([$storefront]));
        $channelRepository->search(Argument::type(Criteria::class), Argument::type(Context::class))
            ->willReturn($searchResult);

        $communication->getChannel('sc-storefront')->willReturn('GENERAL');
        $fieldRolesService->getRoles('sc-storefront')->willThrow(new \RuntimeException('Unauthorized'));
        $fieldRolesService->update(Argument::any(), Argument::any())->shouldNotBeCalled();
        $factfinderLogger->error('Unauthorized')->shouldBeCalled();

        $response = $this->execute(Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(JsonResponse::class);
        Assert::assertSame(Response::HTTP_BAD_REQUEST, $response->getWrappedObject()->getStatusCode());
    }

    public function it_returns_bad_request_when_no_sales_channel_has_factfinder_channel_configured(
        FieldRolesInterface $fieldRolesService,
        Communication $communication,
        EntityRepository $channelRepository,
        LoggerInterface $factfinderLogger,
        EntitySearchResult $searchResult,
    ): void {
        $headless = new SalesChannelEntity();
        $headless->setUniqueIdentifier('sc-headless');
        $headless->setId('sc-headless');

        $searchResult->getEntities()->willReturn(new EntityCollection([$headless]));
        $channelRepository->search(Argument::type(Criteria::class), Argument::type(Context::class))
            ->willReturn($searchResult);

        $communication->getChannel('sc-headless')->willReturn('');
        $fieldRolesService->update(Argument::any(), Argument::any())->shouldNotBeCalled();
        $factfinderLogger->error(Argument::type('string'))->shouldBeCalled();

        $response = $this->execute(Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(JsonResponse::class);
        Assert::assertSame(Response::HTTP_BAD_REQUEST, $response->getWrappedObject()->getStatusCode());
    }
}
