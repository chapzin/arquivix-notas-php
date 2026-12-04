<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;
use InvalidArgumentException;

/**
 * NFS-e invoices: issue, read, list, download documents and send emails.
 *
 * Resources come straight in the response `data`; lists add `pagination`.
 */
final class Invoices
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/invoices
     *
     * @param array<string, mixed> $params `InvoiceCreateParams` (wire camelCase). Identify the
     *        company with `companyId` or `companyTaxId`; `customer` is optional (when sent,
     *        `taxId` is required); `service.code`, `service.municipalityCode` and
     *        `service.description` are optional; `options.type` is `IMMEDIATE` (default), `SCHEDULE`
     *        or `RECURRING` (then `options.recurrence: {frequency: WEEKLY|BIWEEKLY|MONTHLY, endsOn?}`
     *        is required). `purchaseOrder` (up to 60 characters) and `notes` (up to 2000) are optional;
     *        `customer.foreign` describes a customer outside Brazil.
     *        `discount` is the unconditional discount in BRL (0 up to `amount`); `deduction` is the
     *        ISS base deduction declared by the issuer (greater than 0 and less than `amount` minus
     *        `discount`; the invoice is still issued for the full `amount`).
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     *
     * @return Result<mixed> an `Invoice` (queued) for `IMMEDIATE`; for `SCHEDULE` and `RECURRING`
     *         the `Schedule` that was created (snake_case fields, `kind` and `anchor_on`; see
     *         {@see \ArquivixNotas\Types\Schedule::isSchedule()}). Follow its runs with `schedules->listRuns()`.
     */
    public function create(array $params, ?string $idempotencyKey = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices',
            json: $params,
            idempotencyKey: $idempotencyKey,
        );
    }

    /**
     * POST /v1/invoices/batches — issue 1 to 50 invoices in one call, for one company or several.
     *
     * Items are checked one by one: valid ones are saved together, invalid ones come back
     * `rejected` and are not saved. Match `results[].index` to the item you sent, fix only the
     * rejected ones and send them again. Send an `idempotencyKey` per item: the `Idempotency-Key`
     * header is not used by this route.
     *
     * @param list<array<string, mixed>> $invoices items with the fields of {@see create()} plus an
     *        optional `idempotencyKey` (up to 255 characters).
     *
     * @return Result<mixed> array{total: int, accepted: int, rejected: int, results: list<array{
     *         index: int, status: string, replayed?: true, invoice?: array<string, mixed>,
     *         error?: array{code: string, message: string, details?: mixed}}>}
     */
    public function createBatch(array $invoices): Result
    {
        return $this->http->request('POST', '/invoices/batches', json: ['invoices' => $invoices]);
    }

    /**
     * POST /v1/invoices/calculate — estimate the taxes without issuing, storing or charging.
     *
     * Same body as {@see create()}. A fiscal gap is not an error: the result has
     * `status: "blocked"` with `blocking` and `pendingFields`. Money values are decimal strings.
     *
     * @param array<string, mixed> $params `InvoiceCreateParams` (wire camelCase).
     *
     * @return Result<mixed>
     */
    public function calculate(array $params): Result
    {
        return $this->http->request('POST', '/invoices/calculate', json: $params);
    }

    /**
     * GET /v1/invoices/{id}
     *
     * @return Result<mixed>
     */
    public function get(string $id): Result
    {
        return $this->http->request('GET', '/invoices/' . rawurlencode($id));
    }

    /**
     * GET /v1/invoices — cursor-paginated.
     *
     * @param array{
     *     companyId?: string,
     *     status?: string,
     *     from?: string,
     *     to?: string,
     *     externalId?: string,
     *     customerTaxId?: string,
     *     type?: string,
     *     origin?: string,
     *     payment?: 'receivable'|'viewed'|'paid',
     *     limit?: int,
     *     cursor?: string
     * } $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(array $params = []): Result
    {
        return $this->http->list('/invoices', $params, self::plain());
    }

    /**
     * Walk every page of GET /v1/invoices.
     *
     * @param array<string, mixed> $params same shape as {@see list()}.
     *
     * @throws \ArquivixNotas\ArquivixApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = []): \Generator
    {
        return $this->http->iterate('/invoices', $params, self::plain());
    }

    /**
     * GET /v1/invoices/{id}/events — status transitions, cursor-paginated.
     *
     * @param array{limit?: int, cursor?: string} $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function events(string $id, array $params = []): Result
    {
        return $this->http->list(
            '/invoices/' . rawurlencode($id) . '/events',
            $params,
            self::plain(),
        );
    }

    /**
     * GET /v1/invoices/{id}/pdf — raw bytes in `Result->data` as a DownloadedFile.
     *
     * @return Result<mixed>
     */
    public function pdf(string $id, ?string $layout = null): Result
    {
        return $this->http->requestRaw('GET', '/invoices/' . rawurlencode($id) . '/pdf', $layout === null ? null : ['layout' => $layout]);
    }

    /**
     * GET /v1/invoices/{id}/xml — raw bytes in `Result->data` as a DownloadedFile.
     *
     * @return Result<mixed>
     */
    public function xml(string $id): Result
    {
        return $this->http->requestRaw('GET', '/invoices/' . rawurlencode($id) . '/xml');
    }

    /**
     * POST /v1/invoices/{id}/download-url — a short-lived signed URL.
     *
     * @return Result<mixed>
     */
    public function downloadUrl(string $id, string $format): Result
    {
        if ($format !== 'pdf' && $format !== 'xml') {
            throw new InvalidArgumentException('Arquivix: format must be "pdf" or "xml", got: ' . $format);
        }

        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/download-url',
            json: ['format' => $format],
        );
    }

    /**
     * POST /v1/invoices/{id}/email — (re)send the invoice email.
     *
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     * @param string|null $email send to this address instead of the customer's.
     *
     * @return Result<mixed> `InvoiceEmailRequest`: `{emailId, status}`.
     */
    public function sendEmail(string $id, ?string $idempotencyKey = null, ?string $email = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/email',
            json: $email !== null ? ['email' => $email] : null,
            idempotencyKey: $idempotencyKey,
        );
    }

    /**
     * POST /v1/invoices/{id}/substitute — replace an authorized invoice with a corrected one (answers 202
     * with the new invoice, `substitutesInvoiceId` set). Only `description` (why), `service.description`,
     * `purchaseOrder` and `notes` can change. Error `ERROR_INVOICE_NOT_SUBSTITUTABLE`.
     *
     * @param array{description: string, service?: array{description?: string}, purchaseOrder?: string, notes?: string} $params
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     *
     * @return Result<mixed> `Invoice`.
     */
    public function substitute(string $id, array $params, ?string $idempotencyKey = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/substitute',
            json: $params,
            idempotencyKey: $idempotencyKey,
        );
    }

    /**
     * GET /v1/invoices/overview — counters, daily activity and the latest invoices.
     *
     * @param string|null $period `7d` (default) or `30d`.
     * @param string|null $source `arquivix` (default): only the notes issued here; `all`: also the NFS-e the
     *        company issued elsewhere, imported from the national portal; `external`: only those.
     *
     * @return Result<mixed> `InvoiceOverview` (with `source`); an external note in `recentInvoices` is a short
     *         read only line with `source: "external"`.
     */
    public function overview(?string $period = null, ?string $source = null): Result
    {
        return $this->http->request('GET', '/invoices/overview', query: ['period' => $period, 'source' => $source]);
    }

    /**
     * POST /v1/invoices/review — resolve invoices in `manual_review` (up to 100): retry or discard.
     *
     * @param string $action `retry` or `discard`.
     * @param list<string> $invoiceIds
     *
     * @return Result<mixed> `{results: list<{id, outcome: accepted|skipped, reason?}>}`.
     */
    public function review(string $action, array $invoiceIds): Result
    {
        if ($action !== 'retry' && $action !== 'discard') {
            throw new InvalidArgumentException('Arquivix: action must be "retry" or "discard", got: ' . $action);
        }

        return $this->http->request(
            'POST',
            '/invoices/review',
            json: ['action' => $action, 'invoiceIds' => array_values($invoiceIds)],
        );
    }

    /**
     * POST /v1/invoices/{id}/cancel
     *
     * A queued invoice is cancelled at once (`status: "cancelled"`); an authorized one moves to
     * `cancelling` while the cancellation is processed, and a processing one stays `processing`
     * with `cancellationRequestedAt` set. Call {@see get()} later: `cancelled` when done, or back
     * to `authorized` with `lastErrorCode` when the cancellation was rejected.
     *
     * @param string $reason `issue_error`, `service_not_provided` or `other`.
     * @param string|null $description 15 to 255 characters; required for an authorized or
     *        processing invoice, optional for a queued one.
     *
     * @return Result<mixed>
     */
    public function cancel(string $id, string $reason, ?string $description = null): Result
    {
        $body = ['reason' => $reason];
        if ($description !== null) {
            $body['description'] = $description;
        }

        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/cancel', json: $body);
    }

    /** @return \Closure(mixed): mixed */
    /**
     * POST /v1/invoices/validate — simulate an NF-e or NFC-e; nothing is issued.
     *
     * @param array<string, mixed> $params `NfeInvoiceRequest` or `NfceInvoiceRequest` (with `type`).
     *
     * @return Result<mixed> `NfeValidation`.
     */
    public function validate(array $params, bool $includeXml = false): Result
    {
        return $this->http->request('POST', '/invoices/validate', json: $params, query: $includeXml ? ['includeXml' => 'true'] : null);
    }

    /**
     * GET /v1/invoices/external/{externalId} — find a document by your own id.
     *
     * @return Result<mixed>
     */
    public function getByExternalId(string $externalId): Result
    {
        return $this->http->request('GET', '/invoices/external/' . rawurlencode($externalId));
    }

    /**
     * PUT /v1/invoices/{id} — send the corrected body of a rejected NF-e or NFC-e.
     *
     * @param array<string, mixed> $params `NfeRequest` (companyId, recipient, items, payments).
     *
     * @return Result<mixed>
     */
    public function resubmit(string $id, array $params): Result
    {
        return $this->http->request('PUT', '/invoices/' . rawurlencode($id), json: $params);
    }

    /**
     * POST /v1/invoices/{id}/corrections — correction letter of an NF-e.
     *
     * @return Result<mixed>
     */
    public function correct(string $id, string $correction): Result
    {
        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/corrections', json: ['correction' => $correction]);
    }

    /**
     * GET /v1/invoices/{id}/pix — static Pix of an authorized note (key of the company, no
     * reconciliation), of what the customer pays according to the authorized NFS-e.
     *
     * @return Result<mixed> `InvoicePix`: `invoiceId`, `copiaECola` and `amount` (null when there is
     *         nothing to pay) and `unavailable` (`{code, message}` when the amount is in doubt and the
     *         note goes without a Pix, else null).
     */
    public function pix(string $id): Result
    {
        return $this->http->request('GET', '/invoices/' . rawurlencode($id) . '/pix');
    }

    /**
     * PUT /v1/invoices/{id}/payment-terms — due date and payment reminder of one NFS-e.
     *
     * @param string|null $dueDate YYYY-MM-DD (from the issue up to a year ahead), or null to remove it.
     * @param bool|null $reminder true sends the reminder even with the company one off, false never
     *        sends it, null follows the company setting.
     *
     * @return Result<mixed> the invoice. Errors: 409 `ERROR_INVOICE_NOT_PAYABLE`, 422
     *         `ERROR_PAYMENT_DUE_DATE_INVALID`.
     */
    public function setPaymentTerms(string $id, ?string $dueDate, ?bool $reminder): Result
    {
        return $this->http->request(
            'PUT',
            '/invoices/' . rawurlencode($id) . '/payment-terms',
            json: ['dueDate' => $dueDate, 'reminder' => $reminder],
        );
    }

    /**
     * POST /v1/invoices/{id}/paid — marks the note paid by hand (`paidAt`); nothing is reconciled.
     *
     * @return Result<mixed> the invoice.
     */
    public function markPaid(string $id): Result
    {
        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/paid');
    }

    /**
     * DELETE /v1/invoices/{id}/paid — undoes {@see markPaid()}.
     *
     * @return Result<mixed> the invoice.
     */
    public function unmarkPaid(string $id): Result
    {
        return $this->http->request('DELETE', '/invoices/' . rawurlencode($id) . '/paid');
    }

    /**
     * POST /v1/invoices/{id}/discard — give up on a rejected NF-e or NFC-e.
     *
     * @return Result<mixed>
     */
    public function discard(string $id): Result
    {
        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/discard');
    }

    /**
     * POST /v1/invoices/{id}/sync — ask the SEFAZ for the final answer.
     *
     * @return Result<mixed>
     */
    public function sync(string $id): Result
    {
        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/sync');
    }

    /**
     * GET /v1/invoices/{id}/events/{eventId}/xml — raw XML of an event.
     *
     * @return Result<mixed>
     */
    public function eventXml(string $id, string $eventId): Result
    {
        return $this->http->requestRaw('GET', '/invoices/' . rawurlencode($id) . '/events/' . rawurlencode($eventId) . '/xml');
    }

    /**
     * GET /v1/invoices/numbering — last number of each NF-e/NFC-e series.
     *
     * @param string $type `nfe` or `nfce`.
     *
     * @return Result<mixed> list of `NfeLastNumber`.
     */
    public function numbering(string $type, ?string $companyId = null): Result
    {
        return $this->http->request('GET', '/invoices/numbering', query: ['type' => $type, 'companyId' => $companyId]);
    }

    /**
     * GET /v1/invoices/number-gaps — unused ranges of each series.
     *
     * @param string $type `nfe` or `nfce`.
     *
     * @return Result<mixed> list of `NfeNumberGap`.
     */
    public function numberGaps(string $type, ?string $companyId = null): Result
    {
        return $this->http->request('GET', '/invoices/number-gaps', query: ['type' => $type, 'companyId' => $companyId]);
    }

    /**
     * POST /v1/invoices/inutilizations — inutilize a range of numbers.
     *
     * @param array{type: string, companyId: string, series: int, start: int, end: int, justification: string} $params
     *
     * @return Result<mixed> `NfeInutilization`.
     */
    public function createInutilization(array $params, ?string $idempotencyKey = null): Result
    {
        return $this->http->request('POST', '/invoices/inutilizations', json: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * GET /v1/invoices/inutilizations — cursor-paginated.
     *
     * @param array{type: string, companyId?: string, status?: string, limit?: int, cursor?: string} $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function listInutilizations(array $params): Result
    {
        return $this->http->list('/invoices/inutilizations', $params, self::plain());
    }

    /**
     * GET /v1/invoices/inutilizations/{id}/xml — raw XML of an inutilization.
     *
     * @return Result<mixed>
     */
    public function inutilizationXml(string $id, string $type): Result
    {
        return $this->http->requestRaw('GET', '/invoices/inutilizations/' . rawurlencode($id) . '/xml', ['type' => $type]);
    }

    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
