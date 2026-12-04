<?php

declare(strict_types=1);

namespace ArquivixNotas\Tests\Resources;

use ArquivixNotas\Tests\Support\MockApi;
use ArquivixNotas\Types\Invoice;
use PHPUnit\Framework\TestCase;

/**
 * Due date and reminder per note, the receivable filter and the Pix that is not available (contract 0.7.0).
 */
final class ApiV070Test extends TestCase
{
    public function testSetPaymentTermsSendsBothKeysAndReadsTheInvoice(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => ['id' => 'i_1', 'paymentDueDate' => '2026-12-20', 'paymentReminder' => true]]),
            MockApi::json(['data' => ['id' => 'i_1', 'paymentDueDate' => null, 'paymentReminder' => null]]),
        ]);

        $result = $client->invoices->setPaymentTerms('i_1', '2026-12-20', true);
        self::assertNull($result->error);
        self::assertSame('PUT', $mock->getLastRequest()?->getMethod());
        self::assertSame('/v1/invoices/i_1/payment-terms', $mock->getLastRequest()?->getUri()->getPath());
        self::assertSame(['dueDate' => '2026-12-20', 'reminder' => true], json_decode((string) $mock->getLastRequest()?->getBody(), true));
        $invoice = Invoice::fromArray($result->data);
        self::assertSame('2026-12-20', $invoice->paymentDueDate);
        self::assertTrue($invoice->paymentReminder);

        $client->invoices->setPaymentTerms('i_1', null, null);
        self::assertSame(['dueDate' => null, 'reminder' => null], json_decode((string) $mock->getLastRequest()?->getBody(), true));
    }

    public function testInvalidDueDateIsAnError(): void
    {
        [$client] = MockApi::client([
            MockApi::json(['statusCode' => 422, 'code' => 'ERROR_PAYMENT_DUE_DATE_INVALID', 'message' => 'Vencimento inválido', 'requestId' => 'r1'], 422),
        ]);

        $result = $client->invoices->setPaymentTerms('i_1', '2020-01-01', null);

        self::assertSame(422, $result->error?->status);
        self::assertSame('ERROR_PAYMENT_DUE_DATE_INVALID', $result->error?->code);
    }

    public function testListFiltersByPayment(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => [], 'pagination' => ['nextCursor' => null]])]);

        $client->invoices->list(['payment' => 'receivable']);

        self::assertSame('payment=receivable', $mock->getLastRequest()?->getUri()->getQuery());
    }

    public function testPixUnavailableSaysWhy(): void
    {
        [$client] = MockApi::client([MockApi::json(['data' => [
            'invoiceId' => 'i_1', 'copiaECola' => null, 'amount' => null,
            'unavailable' => ['code' => 'ISS_WITHHELD_WITHOUT_AMOUNT', 'message' => 'ISS retido sem o valor retido.'],
        ]])]);

        $pix = $client->invoices->pix('i_1');

        self::assertNull($pix->data['copiaECola']);
        self::assertSame('ISS_WITHHELD_WITHOUT_AMOUNT', $pix->data['unavailable']['code']);
    }
}
