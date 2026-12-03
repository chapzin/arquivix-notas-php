<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Push notices a signed-in person wants. Called with an API key the API answers `403 ERROR_USER_REQUIRED`.
 */
final class NotificationPreferences
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/notification-preferences
     *
     * @return Result<mixed> array{push: array{invoiceAuthorized: bool, invoiceRejected: bool,
     *         invoiceViewed: bool, invoicePaid: bool, dasMeiReminder: bool}}
     */
    public function get(): Result
    {
        return $this->http->request('GET', '/notification-preferences');
    }

    /**
     * PUT /v1/notification-preferences — the notices left out stay as they are.
     *
     * @param array{invoiceAuthorized?: bool, invoiceRejected?: bool, invoiceViewed?: bool,
     *              invoicePaid?: bool, dasMeiReminder?: bool} $push
     *
     * @return Result<mixed> `NotificationPreferences`.
     */
    public function update(array $push): Result
    {
        return $this->http->request('PUT', '/notification-preferences', json: ['push' => $push]);
    }
}
