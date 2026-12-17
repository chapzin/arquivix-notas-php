<?php

declare(strict_types=1);

namespace ArquivixNotas\Tests;

use ArquivixNotas\Webhooks;
use PHPUnit\Framework\TestCase;

final class WebhooksVerifyTest extends TestCase
{
    private const BODY = '{"type":"nfse.invoice.authorized","data":{"id":"inv_1"}}';
    private const SECRET = 'whsec_test_123';
    private const SIGNATURE = 'sha256=8f9bd040d8f717b19618ab3395ddfa4b8c176b8dc863195227b88dd85426bbbc';

    public function testAcceptsTheKnownHmacSha256Vector(): void
    {
        self::assertTrue(Webhooks::verifySignature(self::BODY, self::SIGNATURE, self::SECRET));
    }

    public function testAcceptsSignatureWithSurroundingWhitespace(): void
    {
        self::assertTrue(Webhooks::verifySignature(self::BODY, ' ' . self::SIGNATURE . "\n", self::SECRET));
    }

    public function testRejectsTamperedBody(): void
    {
        $tampered = str_replace('inv_1', 'inv_2', self::BODY);

        self::assertFalse(Webhooks::verifySignature($tampered, self::SIGNATURE, self::SECRET));
    }

    public function testRejectsWrongSecret(): void
    {
        self::assertFalse(Webhooks::verifySignature(self::BODY, self::SIGNATURE, 'whsec_other'));
    }

    public function testRejectsMalformedHeadersAndSecrets(): void
    {
        $hex = '8f9bd040d8f717b19618ab3395ddfa4b8c176b8dc863195227b88dd85426bbbc';

        self::assertFalse(Webhooks::verifySignature(self::BODY, null, self::SECRET));
        self::assertFalse(Webhooks::verifySignature(self::BODY, $hex, self::SECRET));
        self::assertFalse(Webhooks::verifySignature(self::BODY, 'sha256=zzzz', self::SECRET));
        self::assertFalse(Webhooks::verifySignature(self::BODY, 'sha256=' . strtoupper($hex), self::SECRET));
        self::assertFalse(Webhooks::verifySignature(self::BODY, '', self::SECRET));
        self::assertFalse(Webhooks::verifySignature(self::BODY, self::SIGNATURE, ''));
    }

    public function testEventsMatchTheContractEnum(): void
    {
        $spec = json_decode((string) file_get_contents(__DIR__ . '/../spec/openapi.json'), true, 512, JSON_THROW_ON_ERROR);
        $contract = $spec['components']['schemas']['WebhookEventType']['enum'];
        $sdk = Webhooks::WEBHOOK_EVENTS;
        sort($contract);
        sort($sdk);

        self::assertSame($contract, $sdk);
    }

    public function testExportsTwelveWebhookEvents(): void
    {
        self::assertCount(51, Webhooks::WEBHOOK_EVENTS);
        self::assertContains('nfse.invoice.taker_rejected', Webhooks::WEBHOOK_EVENTS);
        self::assertContains('nfse.invoice.cancelled', Webhooks::WEBHOOK_EVENTS);
        self::assertContains('nfse.invoice.cancellation_rejected', Webhooks::WEBHOOK_EVENTS);
        self::assertContains('nfse.invoice.fiscal_discrepancy', Webhooks::WEBHOOK_EVENTS);
        self::assertNotContains('webhook.test', Webhooks::WEBHOOK_EVENTS);
        self::assertContains('nfse.invoice.authorized', Webhooks::WEBHOOK_EVENTS);
    }

    private const V1_SECRET = 'whsec_test_123';
    private const V1_TIMESTAMP = '1797528000';
    private const V1_BODY = '{"id":"evt_1","type":"nfse.invoice.authorized"}';
    private const V1_SIGNATURE = 'v1=426d10cefb4f5edfa3120727c67d6553affe160f8a5a86551f93e20c04b7f2a5';
    private const V1_NOW = 1797528000;

    private static function verifyV1(
        string $body = self::V1_BODY,
        ?string $timestamp = self::V1_TIMESTAMP,
        ?string $signature = self::V1_SIGNATURE,
        string $secret = self::V1_SECRET,
        int $now = self::V1_NOW,
        int $tolerance = 300,
    ): bool {
        return Webhooks::verifySignatureV1($body, $timestamp, $signature, $secret, $tolerance, $now);
    }

    public function testV1AcceptsTheKnownVector(): void
    {
        self::assertTrue(self::verifyV1());
        self::assertTrue(self::verifyV1(timestamp: ' ' . self::V1_TIMESTAMP, signature: self::V1_SIGNATURE . "\n"));
    }

    public function testV1ToleranceInBothDirections(): void
    {
        self::assertTrue(self::verifyV1(now: self::V1_NOW + 300));
        self::assertTrue(self::verifyV1(now: self::V1_NOW - 300));
        self::assertFalse(self::verifyV1(now: self::V1_NOW + 360));
        self::assertFalse(self::verifyV1(now: self::V1_NOW - 360));
        self::assertTrue(self::verifyV1(now: self::V1_NOW + 360, tolerance: 600));
    }

    public function testV1RejectsTamperedBodyAndWrongSecret(): void
    {
        self::assertFalse(self::verifyV1(body: str_replace('evt_1', 'evt_2', self::V1_BODY)));
        self::assertFalse(self::verifyV1(secret: 'whsec_other'));
        self::assertFalse(self::verifyV1(secret: ''));
    }

    public function testV1RejectsMissingOrMalformedTimestamp(): void
    {
        self::assertFalse(self::verifyV1(timestamp: null));
        self::assertFalse(self::verifyV1(timestamp: ''));
        self::assertFalse(self::verifyV1(timestamp: 'abc'));
        self::assertFalse(self::verifyV1(timestamp: '1797528000.5'));
        self::assertFalse(self::verifyV1(timestamp: '1797528001'));
    }

    public function testV1RejectsMissingOrMalformedSignature(): void
    {
        $hex = substr(self::V1_SIGNATURE, 3);
        self::assertFalse(self::verifyV1(signature: null));
        self::assertFalse(self::verifyV1(signature: ''));
        self::assertFalse(self::verifyV1(signature: $hex));
        self::assertFalse(self::verifyV1(signature: 'sha256=' . $hex));
        self::assertFalse(self::verifyV1(signature: 'v1=' . strtoupper($hex)));
        self::assertFalse(self::verifyV1(signature: substr(self::V1_SIGNATURE, 0, -2)));
        self::assertFalse(self::verifyV1(signature: 'v1=zzzz'));
    }
}
