<?php

declare(strict_types=1);

namespace ChristianBrown\MetOfficeWeather;

use ChristianBrown\Database\MetOfficeCurrentWeatherRecorderInterface;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function array_filter;
use function error_log;
use function is_string;

use const ARRAY_FILTER_USE_KEY;

/**
 * Saves every response the wrapped provider builds as the current weather, so
 * the smart home reader can serve it from the database. The write is
 * best-effort: a failure is logged and the response goes out regardless.
 */
final class CurrentWeatherRecordingDataProvider implements DataProviderInterface
{
    private ClockInterface $clock;
    private DataProviderInterface $dataProvider;
    private MetOfficeCurrentWeatherRecorderInterface $recorder;

    public function __construct(DataProviderInterface $dataProvider, MetOfficeCurrentWeatherRecorderInterface $recorder, ClockInterface $clock)
    {
        $this->dataProvider = $dataProvider;
        $this->recorder = $recorder;
        $this->clock = $clock;
    }

    /**
     * @return mixed[]
     */
    public function getData(ServerRequestInterface $request): array
    {
        $data = $this->dataProvider->getData($request);

        try {
            $this->recorder->record(
                array_filter($data, is_string(...), ARRAY_FILTER_USE_KEY),
                $this->clock->now()
            );
        } catch (Throwable $exception) {
            error_log(self::ERROR_LOG_PREFIX.$exception->getMessage());
        }

        return $data;
    }
}
