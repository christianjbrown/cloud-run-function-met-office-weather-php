<?php

declare(strict_types=1);

namespace ChristianBrown\MetOfficeWeather;

use ChristianBrown\CloudRunFunction\DataProviderInterface as BaseDataProviderInterface;

interface DataProviderInterface extends BaseDataProviderInterface
{
    public const string ERROR_LOG_PREFIX = 'Met Office current weather write failed: ';
    public const string ERROR_NO_FORECAST = 'No weather forecast is currently available for this location.';
}
