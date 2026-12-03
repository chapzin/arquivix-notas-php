<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * CT-e (road freight, model 57). Homologação (test) only for now.
 */
final class Cte
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/cte/readiness — whether the carrier is credentialed for CT-e at the SVRS.
     *
     * @return Result<mixed> `CteReadiness`.
     */
    public function readiness(string $companyId): Result
    {
        return $this->http->request('GET', '/cte/readiness', query: ['companyId' => $companyId]);
    }

    /**
     * POST /v1/cte — issue a CT-e.
     *
     * @param array<string, mixed> $params `CteRequest`.
     *
     * @return Result<mixed>
     */
    public function create(array $params, ?string $idempotencyKey = null): Result
    {
        return $this->http->request('POST', '/cte', json: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * GET /v1/cte — cursor-paginated.
     *
     * @param array{companyId?: string, status?: string, limit?: int, cursor?: string} $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(array $params = []): Result
    {
        return $this->http->list('/cte', $params, self::plain());
    }

    /**
     * Walk every page of GET /v1/cte.
     *
     * @param array<string, mixed> $params same shape as {@see list()}.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = []): \Generator
    {
        return $this->http->iterate('/cte', $params, self::plain());
    }

    /** @return Result<mixed> GET /v1/cte/{id} */
    public function get(string $id): Result
    {
        return $this->http->request('GET', self::path($id));
    }

    /**
     * PUT /v1/cte/{id} — send the corrected body of a rejected CT-e.
     *
     * @param array<string, mixed> $params `CteRequest`.
     *
     * @return Result<mixed>
     */
    public function resubmit(string $id, array $params): Result
    {
        return $this->http->request('PUT', self::path($id), json: $params);
    }

    /** @return Result<mixed> POST /v1/cte/{id}/cancel (justification of 15 to 255 characters) */
    public function cancel(string $id, string $justification): Result
    {
        return $this->http->request('POST', self::path($id) . '/cancel', json: ['justification' => $justification]);
    }

    /**
     * POST /v1/cte/{id}/correction — correction letter.
     *
     * @param list<array{group: string, field: string, value: string, item?: int}> $corrections
     *
     * @return Result<mixed>
     */
    public function correct(string $id, array $corrections): Result
    {
        return $this->http->request('POST', self::path($id) . '/correction', json: ['corrections' => $corrections]);
    }

    /** @return Result<mixed> POST /v1/cte/{id}/discard */
    public function discard(string $id): Result
    {
        return $this->http->request('POST', self::path($id) . '/discard');
    }

    /** @return Result<mixed> POST /v1/cte/{id}/sync */
    public function sync(string $id): Result
    {
        return $this->http->request('POST', self::path($id) . '/sync');
    }

    /** @return Result<mixed> GET /v1/cte/{id}/events (plain list) */
    public function listEvents(string $id): Result
    {
        return $this->http->request('GET', self::path($id) . '/events');
    }

    /** @return Result<mixed> GET /v1/cte/{id}/events/{eventId}/xml (raw) */
    public function eventXml(string $id, string $eventId): Result
    {
        return $this->http->requestRaw('GET', self::path($id) . '/events/' . rawurlencode($eventId) . '/xml');
    }

    /** @return Result<mixed> GET /v1/cte/{id}/pdf (raw DACTE) */
    public function pdf(string $id): Result
    {
        return $this->http->requestRaw('GET', self::path($id) . '/pdf');
    }

    /** @return Result<mixed> GET /v1/cte/{id}/xml (raw) */
    public function xml(string $id): Result
    {
        return $this->http->requestRaw('GET', self::path($id) . '/xml');
    }

    private static function path(string $id): string
    {
        return '/cte/' . rawurlencode($id);
    }

    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
