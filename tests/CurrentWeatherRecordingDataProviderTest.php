<?php

declare(strict_types=1);

namespace ChristianBrown\MetOfficeWeather\Tests;

use ChristianBrown\Database\MetOfficeCurrentWeatherRecorderInterface;
use ChristianBrown\MetOfficeWeather\CurrentWeatherRecordingDataProvider;
use ChristianBrown\MetOfficeWeather\DataProviderInterface;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Symfony\Component\Clock\MockClock;

use function file_get_contents;
use function ini_set;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

#[CoversClass(CurrentWeatherRecordingDataProvider::class)]
final class CurrentWeatherRecordingDataProviderTest extends TestCase
{
    private const array DATA = ['temperature' => 12.3, 'weatherTypeName' => 'Cloudy'];
    private const string NOW = '2026-07-22 14:00:00';

    /**
     * @throws Exception
     */
    public function testAWriteFailureIsLoggedAndTheResponseStillGoesOut(): void
    {
        $inner = self::createStub(DataProviderInterface::class);
        $inner->method('getData')->willReturn(self::DATA);
        $recorder = self::createStub(MetOfficeCurrentWeatherRecorderInterface::class);
        $recorder->method('record')->willThrowException(new RuntimeException('test-database-failure'));

        $provider = new CurrentWeatherRecordingDataProvider($inner, $recorder, new MockClock(self::NOW));

        $errorLog = (string) tempnam(sys_get_temp_dir(), 'current-weather-test');
        $previousErrorLog = (string) ini_set('error_log', $errorLog);

        try {
            $actual = $provider->getData(self::createStub(ServerRequestInterface::class));
            $logged = (string) file_get_contents($errorLog);
        } finally {
            ini_set('error_log', $previousErrorLog);
            unlink($errorLog);
        }

        self::assertSame(self::DATA, $actual);
        self::assertStringContainsString(DataProviderInterface::ERROR_LOG_PREFIX.'test-database-failure', $logged);
    }

    /**
     * @throws Exception
     */
    public function testRecordsOnlyNamedFields(): void
    {
        $inner = self::createStub(DataProviderInterface::class);
        $inner->method('getData')->willReturn(['not-named', 'temperature' => 12.3]);
        $recorder = self::createMock(MetOfficeCurrentWeatherRecorderInterface::class);
        $recorder->expects(self::once())
            ->method('record')
            ->with(['temperature' => 12.3], self::anything());

        $provider = new CurrentWeatherRecordingDataProvider($inner, $recorder, new MockClock(self::NOW));

        self::assertSame(['not-named', 'temperature' => 12.3], $provider->getData(self::createStub(ServerRequestInterface::class)));
    }

    /**
     * @throws Exception
     */
    public function testRecordsTheResponseAndReturnsIt(): void
    {
        $request = self::createStub(ServerRequestInterface::class);
        $inner = self::createMock(DataProviderInterface::class);
        $inner->expects(self::once())->method('getData')->with($request)->willReturn(self::DATA);
        $recorder = self::createMock(MetOfficeCurrentWeatherRecorderInterface::class);
        $recorder->expects(self::once())
            ->method('record')
            ->with(self::DATA, new DateTimeImmutable(self::NOW));

        $provider = new CurrentWeatherRecordingDataProvider($inner, $recorder, new MockClock(self::NOW));

        self::assertSame(self::DATA, $provider->getData($request));
    }
}
