<?php

namespace Mmt\TradingServiceSdk\Platforms\MT5\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;

class GetDealsHistoryCommand implements CommandInterface
{
    public function __construct(
        public string $login,
        public ?int $from_timestamp = null,
        public ?int $to_timestamp = null,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'login' => $this->login,
            'from_timestamp' => $this->from_timestamp,
            'to_timestamp' => $this->to_timestamp,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
