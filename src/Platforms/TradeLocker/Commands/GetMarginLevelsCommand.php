<?php

namespace Mmt\TradingServiceSdk\Platforms\TradeLocker\Commands;

use InvalidArgumentException;
use Mmt\TradingServiceSdk\Contracts\CommandInterface;

final class GetMarginLevelsCommand implements CommandInterface
{
    /** @param non-empty-list<string> $logins */
    public function __construct(public readonly array $logins)
    {
        if ($logins === []) {
            throw new InvalidArgumentException('At least one login is required.');
        }
    }

    public function toArray(): array
    {
        return ['logins' => $this->logins];
    }
}
