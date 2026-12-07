<?php

namespace Tests\Unit\PlatformUsers;

use Mmt\TradingServiceSdk\PlatformUsers\Commands\ListPlatformUsersCommand;
use Mmt\TradingServiceSdk\Platforms\TradingService;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;
use Mmt\TradingServiceSdk\TransportDrivers\Drivers\Http\ResponseResult;
use PHPUnit\Framework\TestCase;

final class PlatformUserClientTest extends TestCase
{
    public function test_list_sends_combined_lookup_filters_and_omits_nulls(): void
    {
        $command = new ListPlatformUsersCommand(
            broker_id: 'broker-1',
            account_id: 'account-9',
            login: 'L#801407',
        );
        $result = new ResponseResult('OK', true, []);
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->with($this->callback(
            static fn (TransportPacket $packet): bool => $packet->endpoint === '/v1/admin/platform-users'
                && $packet->metadata === ['method' => 'get']
                && $packet->payload === [
                    'broker_id' => 'broker-1',
                    'account_id' => 'account-9',
                    'login' => 'L#801407',
                ]
        ))->willReturn($result);

        $actual = (new TradingService($transport))->platformUsers()->list($command);

        $this->assertSame($result, $actual);
    }

    public function test_list_without_filters_sends_an_empty_query(): void
    {
        $result = new ResponseResult('OK', true, []);
        $transport = $this->createMock(TransportInterface::class);
        $transport->expects($this->once())->method('send')->with($this->callback(
            static fn (TransportPacket $packet): bool => $packet->endpoint === '/v1/admin/platform-users'
                && $packet->metadata === ['method' => 'get']
                && $packet->payload === []
        ))->willReturn($result);

        $actual = (new TradingService($transport))->platformUsers()->list();

        $this->assertSame($result, $actual);
    }
}
