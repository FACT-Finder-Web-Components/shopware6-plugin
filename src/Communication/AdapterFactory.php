<?php

declare(strict_types=1);

namespace Omikron\FactFinder\Shopware6\Communication;

use Omikron\FactFinder\Communication\Client\ClientBuilder;
use Omikron\FactFinder\Communication\Resource\AdapterFactory as BaseAdapterFactory;
use Omikron\FactFinder\Communication\Resource\Search;
use Omikron\FactFinder\Shopware6\Config\Communication;

class AdapterFactory extends BaseAdapterFactory
{
    public function __construct(
        private readonly ClientBuilder $clientBuilder,
        private readonly Communication $config,
    ) {
        parent::__construct(
            $clientBuilder,
            $config->getVersion(),
            $config->getApiVersion()
        );
    }

    public function getSearchAdapter(): Search
    {
        $apiKey    = $this->config->getApiKey();
        $serverUrl = $this->config->getServerUrl();

        if ($serverUrl === '') {
            throw new \RuntimeException('FACT-Finder Server URL is not configured.');
        }

        if ($apiKey === '') {
            throw new \RuntimeException('FACT-Finder API key is not configured.');
        }

        $searchClientBuilder = clone $this->clientBuilder;
        $searchClientBuilder
            ->withServerUrl($serverUrl)
            ->withApiKey($apiKey);

        $searchFactory = new BaseAdapterFactory(
            $searchClientBuilder,
            $this->config->getVersion(),
            $this->config->getApiVersion()
        );

        return $searchFactory->getSearchAdapter();
    }
}
