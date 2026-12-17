<?php

namespace Tests\Unit\Platforms\MT5;

use Mmt\TradingServiceSdk\Platforms\MT5\Commands\CloseAllPositionsCommand;
use PHPUnit\Framework\TestCase;

class CloseAllPositionsCommandTest extends TestCase
{
    public function test_omits_optional_null_fields(): void
    {
        $command = new CloseAllPositionsCommand(login: '562941');

        $this->assertSame(['login' => '562941'], $command->toArray());
    }

    public function test_includes_symbol_filter_and_comment_when_provided(): void
    {
        $command = new CloseAllPositionsCommand(
            login: '562941',
            symbol_filter: 'EURUSD',
            comment: 'CCNB',
        );

        $this->assertSame([
            'login' => '562941',
            'symbol_filter' => 'EURUSD',
            'comment' => 'CCNB',
        ], $command->toArray());
    }
}
