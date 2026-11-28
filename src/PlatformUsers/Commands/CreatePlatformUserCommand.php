<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

final class CreatePlatformUserCommand implements CommandInterface
{
    /**
     * @param array<string, mixed>|null $credentials Platform-specific credentials object.
     */
    public function __construct(
        public readonly string $broker_id,
        public readonly string $email,
        public readonly ?string $external_user_id = null,
        public readonly ?array $credentials = null,
    ) {}

    /** @return array<string, mixed> */
    #[Override]
    public function toArray(): array
    {
        return array_filter([
            'broker_id' => $this->broker_id,
            'email' => $this->email,
            'external_user_id' => $this->external_user_id,
            'credentials' => $this->credentials,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
