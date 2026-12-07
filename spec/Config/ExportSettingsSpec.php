<?php

declare(strict_types=1);

namespace spec\Omikron\FactFinder\Shopware6\Config;

use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class ExportSettingsSpec extends ObjectBehavior
{
    public function let(SystemConfigService $configService)
    {
        $this->beConstructedWith($configService);
    }

    public function it_will_cast_to_array_null_values(SystemConfigService $configService)
    {
        $configService->get('OmikronFactFinder.config.disabledCustomFields', Argument::any())->willReturn(null);
        $configService->get('OmikronFactFinder.config.disabledPropertyGroups', Argument::any())->willReturn(null);

        $this->getDisabledCustomFields()->shouldReturn([]);
        $this->getDisabledPropertyGroups()->shouldReturn([]);
    }

    public function it_will_cast_to_bool_null_values(SystemConfigService $configService)
    {
        $configService->get('OmikronFactFinder.config.currencyPriceExport', Argument::any())->willReturn(null);
        $this->isMultiCurrencyPriceExportEnable()->shouldReturn(false);
    }

    public function it_returns_safe_defaults_when_export_endpoint_config_is_null(SystemConfigService $configService)
    {
        $configService->get('OmikronFactFinder.config.exportEndpointConfig', 'sales-channel-1')->willReturn(null);

        $this->isExportEndpointEnabled('sales-channel-1')->shouldReturn(false);
        $this->getExportEndpointUsername('sales-channel-1')->shouldReturn('');
        $this->getExportEndpointPassword('sales-channel-1')->shouldReturn('');
    }

    public function it_returns_export_endpoint_settings_for_given_sales_channel(SystemConfigService $configService)
    {
        $configService->get('OmikronFactFinder.config.exportEndpointConfig', 'sales-channel-1')->willReturn([
            'enabled'  => true,
            'username' => 'ff-export-user',
            'password' => 'ff-export-secret',
        ]);

        $this->isExportEndpointEnabled('sales-channel-1')->shouldReturn(true);
        $this->getExportEndpointUsername('sales-channel-1')->shouldReturn('ff-export-user');
        $this->getExportEndpointPassword('sales-channel-1')->shouldReturn('ff-export-secret');
    }
}
