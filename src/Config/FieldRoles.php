<?php

declare(strict_types=1);

namespace Omikron\FactFinder\Shopware6\Config;

use Omikron\FactFinder\Communication\Resource\Search;
use Shopware\Core\System\SystemConfig\SystemConfigService;

use function Omikron\FactFinder\Shopware6\Internal\Utils\safeGetByName;

readonly class FieldRoles implements FieldRolesInterface
{
    public function __construct(
        private Search $search,
        private Communication $communication,
        private SystemConfigService $systemConfig,
    ) {
    }

    public function getRoles(?string $salesChannelId): array
    {
        $channel = $this->communication->getChannel($salesChannelId);

        if ($channel === '') {
            throw new \RuntimeException(sprintf('FACT-Finder channel is not configured for sales channel "%s".', (string) $salesChannelId));
        }

        $searchResult = $this->search->search($channel, '*');
        $fieldRoles   = $searchResult['fieldRoles'] ?? [];

        if (!is_array($fieldRoles) || $fieldRoles === []) {
            throw new \RuntimeException(sprintf('FACT-Finder did not return any field roles for channel "%s".', $channel));
        }

        $mappedRoles = $this->map($fieldRoles);

        if (array_filter($mappedRoles, static fn ($value): bool => $value !== null && $value !== '') === []) {
            throw new \RuntimeException(sprintf('FACT-Finder returned empty field roles for channel "%s".', $channel));
        }

        return $mappedRoles;
    }

    public function update(array $fieldRoles, ?string $salesChannelId): void
    {
        $this->systemConfig->set('OmikronFactFinder.config.fieldRoles', $fieldRoles, $salesChannelId);
    }

    private function map(array $fieldRoles): array
    {
        $getRole = fn (string $key) => safeGetByName($fieldRoles, $key);

        return [
            'brand'                 => $getRole('brand'),
            'deeplink'              => $getRole('deeplink'),
            'description'           => $getRole('description'),
            'displayProductNumber'  => $getRole('productNumber'),
            'ean'                   => $getRole('ean'),
            'imageUrl'              => $getRole('imageUrl'),
            'masterId'              => $getRole('masterId'),
            'price'                 => $getRole('price'),
            'productName'           => $getRole('productName'),
            'productNumber'         => $getRole('productNumber'),
        ];
    }
}
