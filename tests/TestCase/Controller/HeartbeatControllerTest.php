<?php
declare(strict_types=1);

namespace OrcaServices\Heartbeat\Test\TestCase\Controller;

use Cake\Chronos\Chronos;
use Cake\Collection\Collection;
use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use OrcaServices\Heartbeat\Heartbeat\Sensor\Status;
use OrcaServices\Heartbeat\Test\TestApp\TestApplication;

/**
 * HeartbeatController Test
 *
 * @coversDefaultClass \OrcaServices\Heartbeat\Controller\HeartbeatController
 */
class HeartbeatControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->_appClass = TestApplication::class;
    }

    /**
     * Tests index
     *
     * @return void
     * @covers ::index
     */
    public function testIndex(): void
    {
        Chronos::setTestNow('2017-03-30 12:45:37');
        $this->get('/heartbeat');

        $this->assertResponseOk();
        $this->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->assertResponseContains('<title>Heartbeat</title>');

        $systemStatus = $this->viewVariable('systemStatus');
        static::assertInstanceOf(Status::class, $systemStatus);
        $sensorStatuses = $this->viewVariable('sensorStatuses');
        static::assertInstanceOf(Collection::class, $sensorStatuses);
        $sensorStatuses->each(function ($sensorStatus) {
            static::assertInstanceOf(Status::class, $sensorStatus);
        });
    }

    /**
     * Tests index with JSON extension
     *
     * @return void
     * @covers ::viewClasses
     * @covers ::index
     */
    public function testIndexJson(): void
    {
        Chronos::setTestNow('2017-03-30 12:45:37');
        $this->get('/heartbeat.json');

        $this->assertResponseOk();
        $this->assertHeader('Content-Type', 'application/json');
        $this->assertResponseContains('"Heartbeat Status": "OK"');
        $responseBody = (string)$this->_response->getBody();
        static::assertJson($responseBody);

        $systemStatus = $this->viewVariable('systemStatus');
        static::assertInstanceOf(Status::class, $systemStatus);
        $sensorStatuses = $this->viewVariable('sensorStatuses');
        static::assertInstanceOf(Collection::class, $sensorStatuses);
        $sensorStatuses->each(function ($sensorStatus) {
            static::assertInstanceOf(Status::class, $sensorStatus);
        });
    }

    /**
     * Tests that the JSON output is pretty printed or minified depending on configuration and debug mode
     *
     * @param bool|null $prettyPrintJson The configured prettyPrintJson value.
     * @param bool $debug The debug mode.
     * @param string $expected The expected response body.
     * @return void
     * @dataProvider jsonFormattingProvider
     * @covers ::index
     */
    public function testIndexJsonFormatting(?bool $prettyPrintJson, bool $debug, string $expected): void
    {
        Configure::write('debug', $debug);
        Configure::write('App.Heartbeat.prettyPrintJson', $prettyPrintJson);

        $this->get('/heartbeat.json');

        $this->assertResponseOk();
        static::assertSame($expected, (string)$this->_response->getBody());
    }

    /**
     * Data provider for testIndexJsonFormatting
     *
     * @return array<string, array{bool|null, bool, string}>
     */
    public static function jsonFormattingProvider(): array
    {
        $pretty = <<<JSON
        {
            "system": {
                "Heartbeat Status": "OK"
            },
            "sensors": []
        }
        JSON;
        $minified = '{"system":{"Heartbeat Status":"OK"},"sensors":[]}';

        return [
            'not configured, debug on' => [null, true, $pretty],
            'not configured, debug off' => [null, false, $minified],
            'enabled, debug off' => [true, false, $pretty],
            'disabled, debug on' => [false, true, $minified],
        ];
    }

    /**
     * Tests that requests pass if the IP address is allowed or no restriction is configured
     *
     * @param array<string>|null $allowedIps The configured IP addresses.
     * @return void
     * @dataProvider grantedAccessProvider
     * @covers ::initialize
     * @covers \OrcaServices\Heartbeat\Middleware\IpAllowlistMiddleware
     * @todo Move to dedcicated IpAllowlistMiddlewareTest.
     */
    public function testIndexGrantsAccess(?array $allowedIps): void
    {
        Configure::write('App.Heartbeat.allowedIps', $allowedIps);
        $this->configRequest(['environment' => ['REMOTE_ADDR' => '192.0.2.10']]);

        $this->get('/heartbeat');

        $this->assertResponseOk();
    }

    /**
     * Data provider for testIndexGrantsAccess
     *
     * @return array<string, array{array<string>|null}>
     * @todo Move to dedcicated IpAllowlistMiddlewareTest.
     */
    public static function grantedAccessProvider(): array
    {
        return [
            'not configured' => [null],
            'empty array' => [[]],
            'allowed IP' => [['192.0.2.10']],
        ];
    }

    /**
     * Tests that requests from other IP addresses are rejected on all routes
     *
     * @param array<string> $allowedIps The configured IP addresses.
     * @param string $url The requested URL.
     * @return void
     * @dataProvider deniedAccessProvider
     * @covers ::initialize
     * @covers \OrcaServices\Heartbeat\Middleware\IpAllowlistMiddleware
     * @todo Move to dedcicated IpAllowlistMiddlewareTest.
     */
    public function testIndexDeniesAccess(array $allowedIps, string $url): void
    {
        Configure::write('App.Heartbeat.allowedIps', $allowedIps);
        $this->configRequest(['environment' => ['REMOTE_ADDR' => '192.0.2.10']]);
        // The plugin has no error templates, so the exception can't be rendered here.
        $this->disableErrorHandlerMiddleware();

        $this->expectException(ForbiddenException::class);

        $this->get($url);
    }

    /**
     * Data provider for testIndexDeniesAccess
     *
     * @return array<string, array{array<string>, string}>
     * @todo Move to dedcicated IpAllowlistMiddlewareTest.
     */
    public static function deniedAccessProvider(): array
    {
        return [
            'other IP' => [['192.0.2.99'], '/heartbeat'],
            'other IP, JSON' => [['192.0.2.99'], '/heartbeat.json'],
            'other IP, fallback route' => [['192.0.2.99'], '/heartbeat/heartbeat/index'],
        ];
    }
}
