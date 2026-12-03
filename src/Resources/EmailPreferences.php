<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * E-mail preferences of the account (today, the monthly DAS-MEI reminder).
 */
final class EmailPreferences
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/email-preferences
     *
     * @return Result<mixed> array{dasMeiReminder: bool}
     */
    public function get(): Result
    {
        return $this->http->request('GET', '/email-preferences');
    }

    /**
     * PUT /v1/email-preferences
     *
     * @return Result<mixed> array{dasMeiReminder: bool}
     */
    public function update(bool $dasMeiReminder): Result
    {
        return $this->http->request('PUT', '/email-preferences', json: ['dasMeiReminder' => $dasMeiReminder]);
    }
}
