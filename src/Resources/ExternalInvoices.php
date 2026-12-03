<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * NFS-e Arquivix Notas did not issue, imported read only from the national portal: the ones the
 * company issued elsewhere (`direction: issued`) and the ones it received as taker (`received`).
 * They cannot be cancelled or replaced here: `invoices->cancel` and `invoices->substitute` with
 * their id answer `409 ERROR_EXTERNAL_INVOICE_READ_ONLY`.
 */
final class ExternalInvoices
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/external-invoices — newest first.
     *
     * @param array{company_id?: string, direction?: string, year?: int, limit?: int, cursor?: string} $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>} of `ExternalInvoice`.
     */
    public function list(array $params = []): Result
    {
        return $this->http->list('/external-invoices', $params, self::plain());
    }

    /**
     * Walk every page of GET /v1/external-invoices.
     *
     * @param array{company_id?: string, direction?: string, year?: int, limit?: int, cursor?: string} $params
     *
     * @throws \ArquivixNotas\ArquivixApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = []): \Generator
    {
        return $this->http->iterate('/external-invoices', $params, self::plain());
    }

    /**
     * GET /v1/external-invoices/{id}
     *
     * @return Result<mixed> `ExternalInvoice` (`id`, `type: nfse`, `source: external`, `readOnly: true`,
     *         `notice`, `companyId`, `environment`, `direction`, `status`, `accessKey`, `nfseNumber`,
     *         `issuedAt`, `competenceDate`, `amount`, `providerTaxId`, `providerName`, `takerTaxId`,
     *         `takerName`, `serviceCode`, `serviceDescription`, `cancelledAt`, `importedAt`).
     */
    public function get(string $id): Result
    {
        return $this->http->request('GET', '/external-invoices/' . rawurlencode($id));
    }

    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
