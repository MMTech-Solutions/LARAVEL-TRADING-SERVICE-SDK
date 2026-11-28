<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

final class ListPlatformUsersCommand implements CommandInterface
{
    public function __construct(
        public readonly ?string $broker_id = null,
        public readonly ?string $email = null,
    ) {}

    /** @return array<string, mixed> */
    #[Override]
    public function toArray(): array
    {
        return array_filter([
            'broker_id' => $this->broker_id,
            'email' => $this->email,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
