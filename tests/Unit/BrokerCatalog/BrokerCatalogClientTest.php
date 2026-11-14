<?php

namespace Tests\Unit\BrokerCatalog;

use Mmt\TradingServiceSdk\Platforms\TradingService;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;
use Mmt\TradingServiceSdk\TransportDrivers\Drivers\Http\ResponseResult;
use PHPUnit\Framework\TestCase;

final class BrokerCatalogClientTest extends TestCase
{
    public function test_operations_preserve_payloads_encode_ids_and_return_transport_results(): void
    {
        $payload = ['name' => 'Broker', 'broker_type' => 'mt5', 'credentials' => 'opaque',
            'integration' => ['sdk' => ['platform_port' => 0, 'manager_verify_tls' => false]]];
        $patch = ['name' => null, 'integration' => ['sdk' => ['connection_name' => null]]];
        $base = '/v1/admin/broker-catalog';
        $entry = $base.'/broker%2Fone%20%3F%23%25';
        $cases = [
            ['list', [], 'get', $base, [], []],
            ['create', [$payload], 'post', $base, $payload, ['id' => 'broker-id', 'connection_id' => null]],
            ['get', ['broker/one ?#%'], 'get', $entry, [], ['id' => 'broker-id']],
            ['update', ['broker/one ?#%', $patch], 'patch', $entry, $patch, ['id' => 'broker-id']],
            ['delete', ['broker/one ?#%'], 'delete', $entry, [], null],
            ['getServer', ['broker/one ?#%'], 'get', $entry.'/server', [], ['host' => 'example.test']],
        ];

        foreach ($cases as [$method, $arguments, $verb, $endpoint, $expectedPayload, $data]) {
            $result = new ResponseResult('OK', true, $data);
            $transport = $this->createMock(TransportInterface::class);
            $transport->expects($this->once())->method('send')->with($this->callback(
                static fn (TransportPacket $packet): bool => $packet->endpoint === $endpoint
                    && $packet->payload === $expectedPayload && $packet->metadata === ['method' => $verb]
            ))->willReturn($result);

            $actual = (new TradingService($transport))->brokerCatalog()->{$method}(...$arguments);
            $this->assertSame($result, $actual);
            $this->assertSame($data, $actual->getMappedData());
        }
    }

    public function test_service_errors_are_returned_without_retrying(): void
    {
        $result = ResponseResult::fromErrorResponse('{"code":"ERROR_NOT_FOUND","message":"Missing","detail":{"id":"unknown"}}');
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willReturn($result);

        $actual = (new TradingService($transport))->brokerCatalog()->get('unknown');

        $this->assertSame($result, $actual);
        $this->assertTrue($actual->isFailure());
        $this->assertSame(['id' => 'unknown'], $actual->getErrorDetails());
    }
}
