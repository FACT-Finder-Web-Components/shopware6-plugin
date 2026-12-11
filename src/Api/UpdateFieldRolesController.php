<?php

declare(strict_types=1);

namespace Omikron\FactFinder\Shopware6\Api;

use Omikron\FactFinder\Shopware6\Config\Communication;
use Omikron\FactFinder\Shopware6\Config\FieldRolesInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class UpdateFieldRolesController extends AbstractController
{
    public function __construct(
        private readonly FieldRolesInterface $fieldRolesService,
        private readonly Communication $communication,
        private readonly EntityRepository $channelRepository,
        private readonly LoggerInterface $factfinderLogger,
    ) {
    }

    #[Route(
        '/api/_action/field-roles/update',
        name: 'api.action.fact_finder.field_roles.update',
        defaults: ['XmlHttpRequest' => true],
        methods: ['GET']
    )]
    public function execute(Context $context): JsonResponse
    {
        try {
            $updatedCount = 0;

            foreach ($this->fetchSalesChannels($context) as $salesChannel) {
                $salesChannelId = $salesChannel->getId();

                if ($this->communication->getChannel($salesChannelId) === '') {
                    continue;
                }

                $fieldRoles = $this->fieldRolesService->getRoles($salesChannelId);
                $this->fieldRolesService->update($fieldRoles, $salesChannelId);
                $updatedCount++;
            }

            if ($updatedCount === 0) {
                throw new \RuntimeException('No sales channel has a configured FACT-Finder channel.');
            }

            return new JsonResponse();
        } catch (\Exception $e) {
            $this->factfinderLogger->error($e->getMessage());

            return new JsonResponse(
                ['message' => 'Failed to update field roles. Please check your configuration and logs for more information.'],
                400
            );
        }
    }

    private function fetchSalesChannels(Context $context): EntityCollection
    {
        return $this->channelRepository->search(new Criteria(), $context)->getEntities();
    }
}
