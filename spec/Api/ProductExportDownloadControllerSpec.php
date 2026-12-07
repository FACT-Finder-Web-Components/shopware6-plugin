<?php

declare(strict_types=1);

namespace spec\Omikron\FactFinder\Shopware6\Api;

use Omikron\FactFinder\Shopware6\Config\Communication;
use Omikron\FactFinder\Shopware6\Config\ExportSettings;
use Omikron\FactFinder\Shopware6\Export\ExportFilePathProvider;
use PhpSpec\ObjectBehavior;
use PHPUnit\Framework\Assert;
use Prophecy\Argument;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductExportDownloadControllerSpec extends ObjectBehavior
{
    private string $tempFile;

    public function let(
        EntityRepository $channelRepository,
        Communication $communication,
        ExportSettings $exportSettings,
        ExportFilePathProvider $filePathProvider,
        EntitySearchResult $searchResult,
    ): void {
        $this->tempFile = sys_get_temp_dir() . '/export.products.GENERAL.csv';
        file_put_contents($this->tempFile, "ProductNumber;Name\nSW10001;Test Product\n");

        $salesChannel = new SalesChannelEntity();
        $salesChannel->setUniqueIdentifier('sc-id-1');
        $salesChannel->setId('sc-id-1');

        $searchResult->getEntities()->willReturn(new EntityCollection([$salesChannel]));
        $channelRepository->search(Argument::type(Criteria::class), Argument::type(Context::class))
            ->willReturn($searchResult);

        $communication->getChannel('sc-id-1')->willReturn('GENERAL');

        $exportSettings->isExportEndpointEnabled('sc-id-1')->willReturn(true);
        $exportSettings->getExportEndpointUsername('sc-id-1')->willReturn('export-user');
        $exportSettings->getExportEndpointPassword('sc-id-1')->willReturn('export-pass');

        $filePathProvider->resolveExistingFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sc-id-1')
            ->willReturn($this->tempFile);

        $this->beConstructedWith(
            $channelRepository,
            $communication,
            $exportSettings,
            $filePathProvider
        );
    }

    public function letGo(): void
    {
        if (isset($this->tempFile) && file_exists($this->tempFile)) {
            unlink($this->tempFile);
        }
    }

    public function it_throws_not_found_when_channel_does_not_match_any_sales_channel(): void
    {
        $request = $this->createBasicAuthRequest('export-user', 'export-pass');

        $this->shouldThrow(NotFoundHttpException::class)
            ->during('download', ['UNKNOWN_CHANNEL', $request, Context::createDefaultContext()]);
    }

    public function it_throws_not_found_for_path_traversal_input(): void
    {
        $request = $this->createBasicAuthRequest('export-user', 'export-pass');

        $this->shouldThrow(NotFoundHttpException::class)
            ->during('download', ['../../etc/passwd', $request, Context::createDefaultContext()]);
    }

    public function it_throws_not_found_when_endpoint_is_disabled_for_channel(ExportSettings $exportSettings): void
    {
        $exportSettings->isExportEndpointEnabled('sc-id-1')->willReturn(false);
        $request = $this->createBasicAuthRequest('export-user', 'export-pass');

        $this->shouldThrow(NotFoundHttpException::class)
            ->during('download', ['GENERAL', $request, Context::createDefaultContext()]);
    }

    public function it_returns_unauthorized_when_basic_auth_header_is_missing(): void
    {
        $request  = new Request();
        $response = $this->download('GENERAL', $request, Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(Response::class);
        $wrapped = $response->getWrappedObject();
        Assert::assertSame(Response::HTTP_UNAUTHORIZED, $wrapped->getStatusCode());
        Assert::assertStringContainsString('Basic', (string) $wrapped->headers->get('WWW-Authenticate'));
    }

    public function it_returns_unauthorized_when_credentials_are_invalid(): void
    {
        $request  = $this->createBasicAuthRequest('export-user', 'wrong-pass');
        $response = $this->download('GENERAL', $request, Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(Response::class);
        $wrapped = $response->getWrappedObject();
        Assert::assertSame(Response::HTTP_UNAUTHORIZED, $wrapped->getStatusCode());
        Assert::assertStringContainsString('Basic', (string) $wrapped->headers->get('WWW-Authenticate'));
    }

    public function it_returns_unauthorized_when_configured_credentials_are_empty(ExportSettings $exportSettings): void
    {
        $exportSettings->getExportEndpointUsername('sc-id-1')->willReturn('');
        $exportSettings->getExportEndpointPassword('sc-id-1')->willReturn('');

        $request  = $this->createBasicAuthRequest('', '');
        $response = $this->download('GENERAL', $request, Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(Response::class);
        Assert::assertSame(Response::HTTP_UNAUTHORIZED, $response->getWrappedObject()->getStatusCode());
    }

    public function it_throws_not_found_when_export_file_does_not_exist(ExportFilePathProvider $filePathProvider): void
    {
        $filePathProvider->resolveExistingFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sc-id-1')
            ->willReturn(null);

        $request = $this->createBasicAuthRequest('export-user', 'export-pass');

        $this->shouldThrow(NotFoundHttpException::class)
            ->during('download', ['GENERAL', $request, Context::createDefaultContext()]);
    }

    public function it_returns_binary_file_response_for_valid_request(): void
    {
        $request  = $this->createBasicAuthRequest('export-user', 'export-pass');
        $response = $this->download('GENERAL', $request, Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(BinaryFileResponse::class);

        /** @var BinaryFileResponse $wrapped */
        $wrapped = $response->getWrappedObject();
        Assert::assertSame(Response::HTTP_OK, $wrapped->getStatusCode());
        Assert::assertSame('text/csv; charset=UTF-8', $wrapped->headers->get('Content-Type'));
        Assert::assertStringContainsString('attachment', (string) $wrapped->headers->get('Content-Disposition'));
        Assert::assertStringContainsString('export.products.GENERAL.csv', (string) $wrapped->headers->get('Content-Disposition'));
        Assert::assertSame($this->tempFile, $wrapped->getFile()->getPathname());
    }

    public function it_uses_enabled_sales_channel_when_multiple_share_same_factfinder_channel(
        EntityRepository $channelRepository,
        Communication $communication,
        ExportSettings $exportSettings,
        ExportFilePathProvider $filePathProvider,
        EntitySearchResult $searchResult,
    ): void {
        $disabledChannel = new SalesChannelEntity();
        $disabledChannel->setUniqueIdentifier('sc-disabled');
        $disabledChannel->setId('sc-disabled');

        $enabledChannel = new SalesChannelEntity();
        $enabledChannel->setUniqueIdentifier('sc-enabled');
        $enabledChannel->setId('sc-enabled');

        $searchResult->getEntities()->willReturn(new EntityCollection([$disabledChannel, $enabledChannel]));
        $channelRepository->search(Argument::type(Criteria::class), Argument::type(Context::class))
            ->willReturn($searchResult);

        $communication->getChannel('sc-disabled')->willReturn('GENERAL');
        $communication->getChannel('sc-enabled')->willReturn('GENERAL');

        $exportSettings->isExportEndpointEnabled('sc-disabled')->willReturn(false);
        $exportSettings->isExportEndpointEnabled('sc-enabled')->willReturn(true);
        $exportSettings->getExportEndpointUsername('sc-enabled')->willReturn('user-2');
        $exportSettings->getExportEndpointPassword('sc-enabled')->willReturn('pass-2');

        $filePathProvider->resolveExistingFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sc-enabled')
            ->willReturn($this->tempFile);

        $request  = $this->createBasicAuthRequest('user-2', 'pass-2');
        $response = $this->download('GENERAL', $request, Context::createDefaultContext());

        $response->shouldBeAnInstanceOf(BinaryFileResponse::class);
        Assert::assertSame(Response::HTTP_OK, $response->getWrappedObject()->getStatusCode());
    }

    private function createBasicAuthRequest(string $username, string $password): Request
    {
        return new Request([], [], [], [], [], [
            'HTTP_AUTHORIZATION' => 'Basic ' . base64_encode($username . ':' . $password),
        ]);
    }
}
