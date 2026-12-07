<?php

declare(strict_types=1);

namespace Omikron\FactFinder\Shopware6\Export;

use Omikron\FactFinder\Shopware6\Config\Communication;

class ExportFilePathProvider
{
    public const EXPORT_DIRECTORY     = '/var/factfinder';
    public const PRODUCTS_EXPORT_TYPE = 'products';

    public function __construct(
        private readonly Communication $communication,
        private readonly NamingStrategyInterface $namingStrategy,
        private readonly string $kernelProjectDir,
    ) {
    }

    public function getExportDirectory(): string
    {
        return rtrim($this->kernelProjectDir, DIRECTORY_SEPARATOR) . self::EXPORT_DIRECTORY;
    }

    public function getFileName(string $exportType, string $salesChannelId): string
    {
        $channel = $this->communication->getChannel($salesChannelId);

        return $this->namingStrategy->createFeedFileName($exportType, $channel);
    }

    public function getFilePath(string $exportType, string $salesChannelId): string
    {
        return $this->getExportDirectory() . DIRECTORY_SEPARATOR . $this->getFileName($exportType, $salesChannelId);
    }

    public function resolveExistingFilePath(string $exportType, string $salesChannelId): ?string
    {
        $exportDir = realpath($this->getExportDirectory());

        if ($exportDir === false || !is_dir($exportDir)) {
            return null;
        }

        $resolvedPath = realpath($this->getFilePath($exportType, $salesChannelId));

        if ($resolvedPath === false || !is_file($resolvedPath) || !is_readable($resolvedPath)) {
            return null;
        }

        $allowedPrefix = rtrim($exportDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        if (!str_starts_with($resolvedPath, $allowedPrefix)) {
            return null;
        }

        return $resolvedPath;
    }
}
