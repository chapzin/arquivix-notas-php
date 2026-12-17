<?php

declare(strict_types=1);

namespace ArquivixNotas;

/**
 * Webhook helpers: signature verification and the supported event catalog.
 */
final class Webhooks
{
    /**
     * All events a webhook endpoint can subscribe to.
     *
     * @var list<string>
     */
    public const WEBHOOK_EVENTS = [
        'nfse.invoice.authorized',
        'nfse.invoice.rejected',
        'nfse.invoice.failed',
        'nfse.invoice.reconciliation_required',
        'nfse.invoice.manual_review',
        'nfse.invoice.documents_ready',
        'nfse.invoice.email_sent',
        'nfse.invoice.email_failed',
        'nfse.invoice.fiscal_discrepancy',
        'nfse.invoice.cancelled',
        'nfse.invoice.cancellation_rejected',
        'nfse.invoice.taker_rejected',
        'nfe.document.authorized',
        'nfe.document.rejected',
        'nfe.document.denied',
        'nfe.document.failed',
        'nfe.document.reconciliation_required',
        'nfe.document.manual_review',
        'nfe.document.documents_ready',
        'nfe.document.email_sent',
        'nfe.document.email_failed',
        'nfe.document.cancelled',
        'nfe.document.cancellation_rejected',
        'nfe.document.corrected',
        'nfe.inutilization.completed',
        'nfe.inutilization.rejected',
        'nfce.document.authorized',
        'nfce.document.rejected',
        'nfce.document.denied',
        'nfce.document.failed',
        'nfce.document.reconciliation_required',
        'nfce.document.manual_review',
        'nfce.document.documents_ready',
        'nfce.document.email_sent',
        'nfce.document.email_failed',
        'nfce.document.cancelled',
        'nfce.document.cancellation_rejected',
        'nfce.inutilization.completed',
        'nfce.inutilization.rejected',
        'nfce.contingency.deadline_near',
        'nfe.contingency.entered',
        'nfe.contingency.exited',
        'cte.document.authorized',
        'cte.document.rejected',
        'cte.document.denied',
        'cte.document.reconciliation_required',
        'cte.document.manual_review',
        'cte.document.cancelled',
        'cte.document.cancellation_rejected',
        'cte.document.corrected',
        'nfse.invoice.viewed',
    ];

    private function __construct()
    {
    }

    /** Default tolerance of {@see self::verifySignatureV1()}, in seconds. */
    public const DEFAULT_TOLERANCE_SECONDS = 300;

    /**
     * Verify `X-Arquivix-Timestamp` + `X-Arquivix-Signature-V1: v1=<hex>`, the HMAC-SHA256
     * of `<timestamp>.<raw body>`. A timestamp more than `$toleranceSeconds` away from
     * `$now` (Unix seconds, default the current time) is rejected, so a captured delivery
     * cannot be replayed. Comparison is constant-time.
     *
     * Use the raw bytes the server sent — re-serialized JSON will never match.
     */
    public static function verifySignatureV1(
        string $rawBody,
        ?string $timestampHeader,
        ?string $signatureHeader,
        string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $now = null,
    ): bool {
        if ($timestampHeader === null || $signatureHeader === null || $secret === '') {
            return false;
        }

        $timestamp = trim($timestampHeader);
        if (preg_match('/^[0-9]{1,12}$/', $timestamp) !== 1) {
            return false;
        }

        if (abs(($now ?? time()) - (int) $timestamp) > $toleranceSeconds) {
            return false;
        }

        if (preg_match('/^v1=([0-9a-f]{64})$/', trim($signatureHeader), $matches) !== 1) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);

        return hash_equals($expected, $matches[1]);
    }

    /**
     * Verify the previous `X-Arquivix-Signature` header (`sha256=<hex>`, HMAC of the
     * RAW request body only). Comparison is constant-time.
     *
     * @deprecated 0.9.0 Use {@see self::verifySignatureV1()}: this header has no timestamp,
     *             so it does not stop replays, and the API sends it only until 2027-06-30.
     */
    public static function verifySignature(string $rawBody, ?string $signatureHeader, string $secret): bool
    {
        if ($signatureHeader === null || $secret === '') {
            return false;
        }

        if (preg_match('/^sha256=([0-9a-f]{64})$/', trim($signatureHeader), $matches) !== 1) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $matches[1]);
    }
}
