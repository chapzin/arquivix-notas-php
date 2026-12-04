<?php

declare(strict_types=1);

namespace ArquivixNotas\Tests\Resources;

use ArquivixNotas\Tests\Support\MockApi;
use PHPUnit\Framework\TestCase;

/**
 * A payment marks the invoice as paid: what a connection does, payments without a note and the pick (contract 0.8.0).
 */
final class ApiV080Test extends TestCase
{
    public function testUpdateSendsIssueOnPayment(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => ['id' => 'N1', 'issueOnPayment' => false, 'credentialHints' => ['access_token' => '9f3a', 'webhookToken' => null]]]),
        ]);

        $result = $client->integrationConnections->update('N1', false);

        self::assertNull($result->error);
        self::assertSame('PATCH', $mock->getLastRequest()?->getMethod());
        self::assertSame('/v1/integrations/connections/N1', $mock->getLastRequest()?->getUri()->getPath());
        self::assertSame(['issueOnPayment' => false], json_decode((string) $mock->getLastRequest()?->getBody(), true));
        self::assertFalse($result->data['issueOnPayment']);
        self::assertSame(['access_token' => '9f3a', 'webhookToken' => null], $result->data['credentialHints']);
    }

    public function testIssueOnPaymentInLiveIsLocked(): void
    {
        [$client] = MockApi::client([
            MockApi::json(['statusCode' => 409, 'code' => 'ERROR_INTEGRATION_ISSUE_ON_PAYMENT_LOCKED', 'message' => 'Em breve', 'requestId' => 'r1'], 409),
        ]);

        $result = $client->integrationConnections->update('N1', true);

        self::assertSame(409, $result->error?->status);
        self::assertSame('ERROR_INTEGRATION_ISSUE_ON_PAYMENT_LOCKED', $result->error?->code);
    }

    public function testCreateTakesIssueOnPayment(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['id' => 'N1', 'issueOnPayment' => false]], 201)]);

        $client->integrationConnections->create(['provider' => 'asaas', 'companyId' => 'C1', 'credentials' => ['access_token' => 'x'], 'issueOnPayment' => false]);

        $body = json_decode((string) $mock->getLastRequest()?->getBody(), true);
        self::assertFalse($body['issueOnPayment']);
    }

    public function testListUnmatchedWithCandidates(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => [[
            'id' => 'O1',
            'paymentMatch' => 'ambiguous',
            'paidInvoiceId' => null,
            'candidates' => [['invoiceId' => 'I1', 'nfseNumber' => '7', 'amountCents' => 100000, 'issuedAt' => '2026-12-01T00:00:00.000Z', 'paidAt' => null]],
        ]]])]);

        $result = $client->integrationPayments->listUnmatched('test', 20);

        self::assertNull($result->error);
        self::assertSame('/v1/integrations/payments/unmatched', $mock->getLastRequest()?->getUri()->getPath());
        self::assertSame('environment=test&limit=20', $mock->getLastRequest()?->getUri()->getQuery());
        self::assertSame('ambiguous', $result->data[0]['paymentMatch']);
        self::assertSame('I1', $result->data[0]['candidates'][0]['invoiceId']);
    }

    public function testMatchPaymentPostsTheInvoice(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['id' => 'O1', 'paymentMatch' => 'matched', 'paidInvoiceId' => 'I1']])]);

        $result = $client->integrationOperations->matchPayment('O1', 'I1');

        self::assertSame('POST', $mock->getLastRequest()?->getMethod());
        self::assertSame('/v1/integrations/operations/O1/match', $mock->getLastRequest()?->getUri()->getPath());
        self::assertSame(['invoiceId' => 'I1'], json_decode((string) $mock->getLastRequest()?->getBody(), true));
        self::assertSame('matched', $result->data['paymentMatch']);
        self::assertSame('I1', $result->data['paidInvoiceId']);
    }

    public function testUnknownPaymentMatchPassesThrough(): void
    {
        [$client] = MockApi::client([MockApi::json(['data' => ['id' => 'O1', 'paymentMatch' => 'something_new']])]);

        self::assertSame('something_new', $client->integrationOperations->get('O1')->data['paymentMatch']);
    }
}
