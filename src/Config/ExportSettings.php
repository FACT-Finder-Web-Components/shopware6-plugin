<?php

declare(strict_types=1);

namespace Omikron\FactFinder\Shopware6\Config;

class ExportSettings extends BaseConfig
{
    private const EXPORT_ENDPOINT_CONFIG_KEY = 'exportEndpointConfig';

    public function getDisabledPropertyGroups(): array
    {
        return $this->toArray($this->config('disabledPropertyGroups'));
    }

    public function getDisabledCustomFields(): array
    {
        return $this->toArray($this->config('disabledCustomFields'));
    }

    public function isMultiCurrencyPriceExportEnable(): bool
    {
        return (bool) $this->config('currencyPriceExport');
    }

    public function isExportCacheEnable(): bool
    {
        return (bool) $this->config('enableExportCache');
    }

    public function isExportEndpointEnabled(?string $salesChannelId = null): bool
    {
        $endpointConfig = $this->getExportEndpointConfig($salesChannelId);

        return (bool) ($endpointConfig['enabled'] ?? false);
    }

    public function getExportEndpointUsername(?string $salesChannelId = null): string
    {
        $endpointConfig = $this->getExportEndpointConfig($salesChannelId);

        return (string) ($endpointConfig['username'] ?? '');
    }

    public function getExportEndpointPassword(?string $salesChannelId = null): string
    {
        $endpointConfig = $this->getExportEndpointConfig($salesChannelId);

        return (string) ($endpointConfig['password'] ?? '');
    }

    private function getExportEndpointConfig(?string $salesChannelId = null): array
    {
        $value = $this->config(self::EXPORT_ENDPOINT_CONFIG_KEY, $salesChannelId);

        return is_array($value) ? $value : [];
    }

    private function toArray(?array $value): array
    {
        return (array) $value;
    }
}
