<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Phones that get push notices. They belong to a signed-in person: called with an API key the API
 * answers `403 ERROR_USER_REQUIRED`.
 */
final class Devices
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/devices — registers the FCM token of a phone. The token is never answered back.
     *
     * @param string $platform `android` or `ios`.
     *
     * @return Result<mixed> `Device` (`id`, `platform`, `createdAt`, `updatedAt`).
     */
    public function register(string $token, string $platform): Result
    {
        return $this->http->request('POST', '/devices', json: ['token' => $token, 'platform' => $platform]);
    }

    /**
     * DELETE /v1/devices/{id} — `404 ERROR_DEVICE_NOT_FOUND` for an unknown device.
     *
     * @return Result<mixed> `{deleted: true}`.
     */
    public function delete(string $id): Result
    {
        return $this->http->request('DELETE', '/devices/' . rawurlencode($id));
    }
}
