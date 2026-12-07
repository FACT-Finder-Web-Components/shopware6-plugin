<?php

declare(strict_types=1);

namespace spec\Omikron\FactFinder\Shopware6\Export;

use Omikron\FactFinder\Shopware6\Config\Communication;
use Omikron\FactFinder\Shopware6\Export\ChannelTypeNamingStrategy;
use Omikron\FactFinder\Shopware6\Export\ExportFilePathProvider;
use PhpSpec\ObjectBehavior;
use PHPUnit\Framework\Assert;

class ExportFilePathProviderSpec extends ObjectBehavior
{
    private string $tempProjectDir;

    public function let(Communication $communication): void
    {
        $this->tempProjectDir = sys_get_temp_dir() . '/ff_export_path_spec_' . uniqid('', true);
        mkdir($this->tempProjectDir . '/var/factfinder', 0777, true);

        $this->beConstructedWith(
            $communication,
            new ChannelTypeNamingStrategy(),
            $this->tempProjectDir
        );
    }

    public function letGo(): void
    {
        $this->removeDirectory($this->tempProjectDir);
    }

    public function it_builds_export_directory_and_file_path(Communication $communication): void
    {
        $communication->getChannel('sales-channel-1')->willReturn('GENERAL');

        $this->getExportDirectory()->shouldReturn($this->tempProjectDir . '/var/factfinder');
        $this->getFileName(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sales-channel-1')
            ->shouldReturn('export.products.GENERAL.csv');
        $this->getFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sales-channel-1')
            ->shouldReturn($this->tempProjectDir . '/var/factfinder/export.products.GENERAL.csv');
    }

    public function it_resolves_existing_file_inside_export_directory(Communication $communication): void
    {
        $communication->getChannel('sales-channel-1')->willReturn('GENERAL');
        $filePath = $this->tempProjectDir . '/var/factfinder/export.products.GENERAL.csv';
        file_put_contents($filePath, "ProductNumber;Name\nP1;Shirt\n");

        $resolved = $this->resolveExistingFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sales-channel-1');

        Assert::assertSame(realpath($filePath), $resolved->getWrappedObject());
    }

    public function it_returns_null_when_export_file_does_not_exist(Communication $communication): void
    {
        $communication->getChannel('sales-channel-1')->willReturn('MISSING');

        $this->resolveExistingFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sales-channel-1')
            ->shouldReturn(null);
    }

    public function it_blocks_path_traversal_outside_export_directory(Communication $communication): void
    {
        file_put_contents($this->tempProjectDir . '/secret.csv', "secret\n");
        $communication->getChannel('sales-channel-1')->willReturn('/../../../secret');

        $this->beConstructedWith(
            $communication,
            new class implements \Omikron\FactFinder\Shopware6\Export\NamingStrategyInterface {
                public function createFeedFileName(...$parts): string
                {
                    return '../../secret.csv';
                }
            },
            $this->tempProjectDir
        );

        $this->resolveExistingFilePath(ExportFilePathProvider::PRODUCTS_EXPORT_TYPE, 'sales-channel-1')
            ->shouldReturn(null);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
