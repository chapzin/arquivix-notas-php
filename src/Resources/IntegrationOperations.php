<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Operations (sales) received through a connection.
 */
final class IntegrationOperations
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * PATCH /v1/integrations/operations/{id}/customer — fill in the customer of an operation waiting for it.
     *
     * @param array{taxId: string, name?: string, email?: string} $params
     *
     * @return Result<mixed> `IntegrationOperation`.
     */
    public function completeCustomer(string $id, array $params): Result
    {
        return $this->http->request('PATCH', self::path($id) . '/customer', json: $params);
    }

    /**
     * POST /v1/integrations/operations/{id}/match — say which invoice an `ambiguous` or `unmatched`
     * payment is for and mark it as paid. 409 `ERROR_PAYMENT_NOT_PENDING`, `ERROR_PAYMENT_INVOICE_INVALID`
     * or `ERROR_PAYMENT_INVOICE_ALREADY_PAID`.
     *
     * @return Result<mixed> `IntegrationOperation` (`paymentMatch` `matched`, `paidInvoiceId`).
     */
    public function matchPayment(string $id, string $invoiceId): Result
    {
        return $this->http->request('POST', self::path($id) . '/match', json: ['invoiceId' => $invoiceId]);
    }

    /**
     * POST /v1/integrations/operations/{id}/retry — try to issue the invoice again (a payment looks again for its invoice).
     *
     * @return Result<mixed> `IntegrationOperationRetry`: `{state, operationId, lastError}`.
     */
    public function retry(string $id): Result
    {
        return $this->http->request('POST', self::path($id) . '/retry');
    }

    /**
     * GET /v1/integrations/operations — sales that wait for you (plain list).
     *
     * @return Result<mixed> list of `IntegrationOperation`.
     */
    public function listPending(?string $environment = null, ?int $limit = null): Result
    {
        return $this->http->request('GET', '/integrations/operations', query: ['environment' => $environment, 'limit' => $limit]);
    }

    /**
     * GET /v1/integrations/operations/{id} — one operation with what it is missing.
     *
     * @return Result<mixed>
     */
    public function get(string $id): Result
    {
        return $this->http->request('GET', self::path($id));
    }

    /**
     * POST /v1/integrations/operations/{id}/ignore — give up on a sale.
     *
     * @return Result<mixed> `IntegrationOperation`.
     */
    public function ignore(string $id, string $reason): Result
    {
        return $this->http->request('POST', self::path($id) . '/ignore', json: ['reason' => $reason]);
    }

    /**
     * POST /v1/integrations/operations/{id}/resolve — complete the data of a sale and issue its invoice. Safe to repeat.
     *
     * @param array{customer?: array<string, mixed>, sendEmail?: bool, service?: array<string, mixed>} $params
     *
     * @return Result<mixed>
     */
    public function resolve(string $id, array $params): Result
    {
        return $this->http->request('POST', self::path($id) . '/resolve', json: $params);
    }

    private static function path(string $id): string
    {
        return '/integrations/operations/' . rawurlencode($id);
    }
}
