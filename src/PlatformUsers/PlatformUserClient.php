<?php

namespace Mmt\TradingServiceSdk\PlatformUsers;

use InvalidArgumentException;
use Mmt\TradingServiceSdk\Contracts\CommandInterface;
use Mmt\TradingServiceSdk\PlatformUsers\Commands\CreatePlatformUserCommand;
use Mmt\TradingServiceSdk\PlatformUsers\Commands\ListPlatformUsersCommand;
use Mmt\TradingServiceSdk\PlatformUsers\Commands\RegisterPlatformUserAccountCommand;
use Mmt\TradingServiceSdk\PlatformUsers\Commands\UpdatePlatformUserCommand;
use Mmt\TradingServiceSdk\PlatformUsers\DTOs\PlatformUserData;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\ActionResultInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportInterface;
use Mmt\TradingServiceSdk\TransportDrivers\Contracts\TransportPacket;

/**
 * Administrative API for platform user profiles and their trading account links.
 *
 * Credentials are passed through unchanged because the API stores and returns them
 * as received. Callers should handle responses from list/get/create/update accordingly.
 */
final class PlatformUserClient
{
    private const ENDPOINT = '/v1/admin/platform-users';

    public function __construct(private readonly TransportInterface $transport) {}

    /**
     * List users or look up the user that owns an account.
     *
     * Filters combine. broker_id and email check whether a user already exists
     * on a broker. account_id or login returns the owner of an account. An
     * account with no user yields an empty list. Credentials are included.
     *
     * @param  ListPlatformUsersCommand|null  $command
     * @return ActionResultInterface<PlatformUserData[]>
     */
    public function list(?CommandInterface $command = null): ActionResultInterface
    {
        if ($command !== null && ! $command instanceof ListPlatformUsersCommand) {
            throw new InvalidArgumentException('Expected '.ListPlatformUsersCommand::class);
        }

        return $this->send('get', self::ENDPOINT, $command?->toArray() ?? []);
    }

    /**
     * Create a platform user profile.
     *
     * The payload may include broker_id, email, external_user_id and platform-specific
     * credentials. Credentials are stored and returned by the API as sent.
     *
     * @param  CreatePlatformUserCommand  $command
     * @return ActionResultInterface<PlatformUserData>
     */
    public function create(CommandInterface $command): ActionResultInterface
    {
        if (! $command instanceof CreatePlatformUserCommand) {
            throw new InvalidArgumentException('Expected '.CreatePlatformUserCommand::class);
        }

        return $this->send('post', self::ENDPOINT, $command->toArray());
    }

    /**
     * Retrieve a platform user profile, including its credentials as stored by the API.
     *
     * @return ActionResultInterface<PlatformUserData>
     */
    public function get(string $userId): ActionResultInterface
    {
        return $this->send('get', $this->userEndpoint($userId));
    }

    /**
     * Update a platform user profile. A supplied credentials object replaces the stored object.
     *
     * @param  UpdatePlatformUserCommand  $command
     * @return ActionResultInterface<PlatformUserData>
     */
    public function update(string $userId, CommandInterface $command): ActionResultInterface
    {
        if (! $command instanceof UpdatePlatformUserCommand) {
            throw new InvalidArgumentException('Expected '.UpdatePlatformUserCommand::class);
        }

        return $this->send('patch', $this->userEndpoint($userId), $command->toArray());
    }

    /**
     * Delete a platform user profile and its account links. Trading accounts remain catalogued.
     *
     * @return ActionResultInterface<null>
     */
    public function delete(string $userId): ActionResultInterface
    {
        return $this->send('delete', $this->userEndpoint($userId));
    }

    /**
     * Link an account that already exists on the platform to this user profile.
     *
     * Payload fields are login and optional service_ids. The API catalogues the login
     * on the broker and merges any service grants before linking it.
     *
     * @param  RegisterPlatformUserAccountCommand  $command
     * @return ActionResultInterface<PlatformUserData>
     */
    public function registerAccount(string $userId, CommandInterface $command): ActionResultInterface
    {
        if (! $command instanceof RegisterPlatformUserAccountCommand) {
            throw new InvalidArgumentException('Expected '.RegisterPlatformUserAccountCommand::class);
        }

        return $this->send('post', $this->userEndpoint($userId).'/accounts', $command->toArray());
    }

    /**
     * Remove an account link while leaving the account and its service grants in the catalog.
     *
     * @return ActionResultInterface<PlatformUserData>
     */
    public function unlinkAccount(string $userId, string $accountId): ActionResultInterface
    {
        return $this->send(
            'delete',
            $this->userEndpoint($userId).'/accounts/'.rawurlencode($accountId)
        );
    }

    private function userEndpoint(string $userId): string
    {
        return self::ENDPOINT.'/'.rawurlencode($userId);
    }

    /** @param array<string, mixed> $payload */
    private function send(string $method, string $endpoint, array $payload = []): ActionResultInterface
    {
        return $this->transport->send(new TransportPacket(
            endpoint: $endpoint,
            payload: $payload,
            metadata: ['method' => $method],
        ));
    }
}
