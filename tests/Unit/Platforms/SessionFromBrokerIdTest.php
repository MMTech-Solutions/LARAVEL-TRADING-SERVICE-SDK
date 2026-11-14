<?php

namespace Tests\Unit\Platforms;

use Mmt\TradingServiceSdk\Platforms\TradingService;
use Mmt\TradingServiceSdk\Session\BrokerSession;
use Mmt\TradingServiceSdk\Session\BrokerSessionInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;
use Mmt\TradingServiceSdk\TransportDrivers\Drivers\Http\ResponseResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

final class SessionFromBrokerIdTest extends TestCase
{
    public function test_resolves_catalog_connection_and_returns_session_with_one_lookup(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->with($this->callback(
            static fn (TransportPacket $packet): bool => $packet->endpoint === '/v1/admin/broker-catalog/broker%2F1'
                && $packet->metadata === ['method' => 'get'] && $packet->payload === []
        ))->willReturn(new ResponseResult('OK', true, ['id' => 'broker/1', 'connection_id' => 'connection-2']));

        $session = (new TradingService($transport))->sessionFromBrokerId('broker/1');

        $this->assertInstanceOf(BrokerSessionInterface::class, $session);
        $this->assertSame('connection-2', (new ReflectionProperty(BrokerSession::class, 'connectionId'))->getValue($session));
    }

    public function test_failed_lookup_throws_without_retry_or_connection_request(): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willReturn(new ResponseResult('ERROR_NOT_FOUND', false));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to retrieve broker from catalog.');

        (new TradingService($transport))->sessionFromBrokerId('missing');
    }

    #[DataProvider('unavailableConnections')]
    public function test_unavailable_connection_throws_without_connecting(mixed $data): void
    {
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->willReturn(new ResponseResult('OK', true, $data));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Catalog broker has no valid connection_id available.');

        (new TradingService($transport))->sessionFromBrokerId('broker-1');
    }

    public static function unavailableConnections(): array
    {
        return [
            'null payload' => [null],
            'malformed payload' => ['invalid'],
            'missing id' => [['id' => 'broker-1']],
            'null id' => [['connection_id' => null]],
            'empty id' => [['connection_id' => '']],
            'blank id' => [['connection_id' => '   ']],
            'numeric id' => [['connection_id' => 123]],
            'array id' => [['connection_id' => ['connection-2']]],
        ];
    }
}
