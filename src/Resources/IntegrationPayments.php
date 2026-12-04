<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Payments of connections with `issueOnPayment` false that marked no invoice as paid.
 */
final class IntegrationPayments
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/integrations/payments/unmatched — `paymentMatch` `ambiguous` (see `candidates`) or `unmatched`, newest first.
     *
     * @return Result<mixed> list of `IntegrationUnmatchedPayment`: an `IntegrationOperation` plus
     *                       `candidates` of `{invoiceId, nfseNumber, amountCents, issuedAt, paidAt}`.
     */
    public function listUnmatched(?string $environment = null, ?int $limit = null): Result
    {
        return $this->http->request('GET', '/integrations/payments/unmatched', query: ['environment' => $environment, 'limit' => $limit]);
    }
}
