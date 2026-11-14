<?php

namespace Tests\Unit\TransportDrivers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;
use Mmt\TradingServiceSdk\TransportDrivers\Drivers\Http\TradingServiceHttpClient;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class DeleteHttpTest extends TestCase
{
    public function test_delete_handles_success_http_error_and_connection_failure(): void
    {
        $success = '{"code":"OK","message":"","data":null}';
        $error = '{"code":"ERROR_NOT_FOUND","message":"Missing","detail":{"id":"unknown"}}';
        $stack = HandlerStack::create(new MockHandler([
            new Response(200, [], $success),
            new Response(404, [], $error),
            new ConnectException('Offline', new Request('DELETE', 'http://example.test')),
        ]));
        $history = [];
        $stack->push(Middleware::history($history));
        $http = new Client(['handler' => $stack, 'base_uri' => 'http://example.test']);
        $transport = (new ReflectionClass(TradingServiceHttpClient::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(TradingServiceHttpClient::class, 'http'))->setValue($transport, $http);
        $packet = new TransportPacket('/v1/admin/broker-catalog/broker-1', [], ['method' => 'delete', 'timeout' => 2.5]);

        $result = $transport->send($packet);
        $this->assertTrue($result->isSuccess());
        $this->assertNull($result->getMappedData());
        $this->assertSame($success, $result->getRawResponse());

        $result = $transport->send($packet);
        $this->assertTrue($result->isFailure());
        $this->assertSame('ERROR_NOT_FOUND', $result->getCode());
        $this->assertSame('Missing', $result->getMessage());
        $this->assertSame(['id' => 'unknown'], $result->getErrorDetails());

        $result = $transport->send($packet);
        $this->assertTrue($result->isFailure());
        $this->assertSame('FATAL_ERROR', $result->getCode());
        $this->assertCount(3, $history);
        foreach ($history as $transaction) {
            $this->assertSame('DELETE', $transaction['request']->getMethod());
            $this->assertSame('/v1/admin/broker-catalog/broker-1', $transaction['request']->getUri()->getPath());
            $this->assertSame('', (string) $transaction['request']->getBody());
            $this->assertSame(2.5, $transaction['options']['timeout']);
        }
    }
}
