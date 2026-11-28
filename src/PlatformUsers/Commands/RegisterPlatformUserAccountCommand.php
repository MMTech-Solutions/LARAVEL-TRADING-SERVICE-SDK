<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

final class RegisterPlatformUserAccountCommand implements CommandInterface
{
    /**
     * @param list<string>|null $service_ids Service grants to merge into the catalogued account.
     */
    public function __construct(
        public readonly string $login,
        public readonly ?array $service_ids = null,
    ) {}

    /** @return array<string, mixed> */
    #[Override]
    public function toArray(): array
    {
        return array_filter([
            'login' => $this->login,
            'service_ids' => $this->service_ids,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
