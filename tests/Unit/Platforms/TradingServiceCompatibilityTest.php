<?php

namespace Tests\Unit\Platforms;

use Exception;
use Mmt\TradingServiceSdk\Contracts\ConnectCommandInterface;
use Mmt\TradingServiceSdk\Platforms\TradingService;
use Mmt\TradingServiceSdk\Session\BrokerSession;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;
use Mmt\TradingServiceSdk\TransportDrivers\Drivers\Http\ResponseResult;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class TradingServiceCompatibilityTest extends TestCase
{
    public function test_connect_preserves_legacy_request_and_connection_id_reference(): void
    {
        $command = $this->createStub(ConnectCommandInterface::class);
        $command->method('platformSlug')->willReturn('mt5');
        $command->method('toArray')->willReturn(['server' => 'example.test', 'login' => 'manager']);
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->with($this->callback(
            static fn (TransportPacket $packet): bool => $packet->endpoint === '/v1/admin/brokers/connect/mt5'
                && $packet->metadata === ['method' => 'post']
                && $packet->payload === ['server' => 'example.test', 'login' => 'manager']
        ))->willReturn(new ResponseResult('OK', true, ['connection_id' => 'connection-1', 'broker_key' => 'broker-key']));

        $session = (new TradingService($transport))->connect($command, $connectionId);

        $this->assertSame('connection-1', $connectionId);
        $this->assertSame($connectionId, (new ReflectionProperty(BrokerSession::class, 'connectionId'))->getValue($session));
    }

    public function test_connect_preserves_failure_exception(): void
    {
        $command = $this->createStub(ConnectCommandInterface::class);
        $command->method('platformSlug')->willReturn('mt5');
        $command->method('toArray')->willReturn([]);
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willReturn(new ResponseResult('ERROR', false));
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Failed to create connection');

        (new TradingService($transport))->connect($command);
    }

    public function test_disconnect_preserves_legacy_request(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->with($this->callback(
            static fn (TransportPacket $packet): bool => $packet->endpoint === '/v1/admin/brokers/disconnect'
                && $packet->metadata === ['method' => 'post'] && $packet->payload === ['connection_id' => 'connection-1']
        ))->willReturn(new ResponseResult('OK', true));

        (new TradingService($transport))->disconnect('connection-1');
    }

    public function test_from_connection_id_does_not_call_transport(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->never())->method('send');

        $session = (new TradingService($transport))->fromConnectionId('connection-1');

        $this->assertInstanceOf(BrokerSession::class, $session);
        $this->assertSame('connection-1', (new ReflectionProperty(BrokerSession::class, 'connectionId'))->getValue($session));
    }
}
