<?php

declare(strict_types=1);

namespace Omikron\FactFinder\Shopware6\Api;

use Omikron\FactFinder\Shopware6\Config\Communication;
use Omikron\FactFinder\Shopware6\Config\ExportSettings;
use Omikron\FactFinder\Shopware6\Export\ExportFilePathProvider;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class ProductExportDownloadController extends AbstractController
{
    private const BASIC_AUTH_REALM = 'FACT-Finder Export';

    public function __construct(
        private readonly EntityRepository $channelRepository,
        private readonly Communication $communication,
        private readonly ExportSettings $exportSettings,
        private readonly ExportFilePathProvider $filePathProvider,
    ) {
    }

    #[Route(
        path: '/api/fact-finder/export/products/{channel}',
        name: 'api.fact_finder.export.products.download',
        requirements: ['channel' => '[^/]+'],
        defaults: ['auth_required' => false],
        methods: ['GET']
    )]
    public function download(string $channel, Request $request, Context $context): Response
    {
        $enabledChannelIds = $this->findEnabledSalesChannelIds($channel, $context);

        if ($enabledChannelIds === []) {
            throw new NotFoundHttpException('Export endpoint is not available for the requested channel.');
        }

        $matchedChannelId = $this->authenticateRequest($request, $enabledChannelIds);

        if ($matchedChannelId === null) {
            return new Response(
                'Unauthorized',
                Response::HTTP_UNAUTHORIZED,
                ['WWW-Authenticate' => sprintf('Basic realm="%s"', self::BASIC_AUTH_REALM)]
            );
        }

        $filePath = $this->filePathProvider->resolveExistingFilePath(
            ExportFilePathProvider::PRODUCTS_EXPORT_TYPE,
            $matchedChannelId
        );

        if ($filePath === null) {
            throw new NotFoundHttpException('Product export file not found.');
        }

        $response = new BinaryFileResponse($filePath);
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($filePath));

        return $response;
    }

    /**
     * @return list<string>
     */
    private function findEnabledSalesChannelIds(string $channel, Context $context): array
    {
        if ($channel === '') {
            return [];
        }

        $salesChannels = $this->channelRepository->search(new Criteria(), $context)->getEntities();
        $matchedIds    = [];

        foreach ($salesChannels as $salesChannel) {
            $salesChannelId    = $salesChannel->getId();
            $configuredChannel = $this->communication->getChannel($salesChannelId);

            if ($configuredChannel !== $channel) {
                continue;
            }

            if (!$this->exportSettings->isExportEndpointEnabled($salesChannelId)) {
                continue;
            }

            $matchedIds[] = $salesChannelId;
        }

        return $matchedIds;
    }

    /**
     * @param list<string> $salesChannelIds
     */
    private function authenticateRequest(Request $request, array $salesChannelIds): ?string
    {
        $providedUser = $request->getUser();
        $providedPass = $request->getPassword();

        if ($providedUser === null || $providedPass === null) {
            return null;
        }

        foreach ($salesChannelIds as $salesChannelId) {
            if ($this->hasValidCredentials($salesChannelId, $providedUser, $providedPass)) {
                return $salesChannelId;
            }
        }

        return null;
    }

    private function hasValidCredentials(string $salesChannelId, string $providedUser, string $providedPass): bool
    {
        $expectedUser = $this->exportSettings->getExportEndpointUsername($salesChannelId);
        $expectedPass = $this->exportSettings->getExportEndpointPassword($salesChannelId);

        if ($expectedUser === '' || $expectedPass === '') {
            return false;
        }

        $userMatches = hash_equals($expectedUser, $providedUser);
        $passMatches = hash_equals($expectedPass, $providedPass);

        return $userMatches && $passMatches;
    }
}
