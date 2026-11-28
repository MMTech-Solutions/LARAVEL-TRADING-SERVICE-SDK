<?php

namespace Mmt\TradingServiceSdk\PlatformUsers\Commands;

use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Override;

final class UpdatePlatformUserCommand implements CommandInterface
{
    /**
     * @param array<string, mixed>|null $credentials Replaces the stored credentials object when supplied.
     */
    public function __construct(
        public readonly ?string $email = null,
        public readonly ?string $external_user_id = null,
        public readonly ?array $credentials = null,
    ) {}

    /** @return array<string, mixed> */
    #[Override]
    public function toArray(): array
    {
        return array_filter([
            'email' => $this->email,
            'external_user_id' => $this->external_user_id,
            'credentials' => $this->credentials,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
