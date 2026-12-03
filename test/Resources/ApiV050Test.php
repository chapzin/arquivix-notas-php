<?php

declare(strict_types=1);

namespace ArquivixNotas\Tests\Resources;

use ArquivixNotas\Tests\Support\MockApi;
use ArquivixNotas\Types\Invoice;
use ArquivixNotas\Webhooks;
use PHPUnit\Framework\TestCase;

/**
 * Pix, manual payment mark and e-mail preferences (request shape is covered by OperationsTest).
 */
final class ApiV050Test extends TestCase
{
    public function testSetPixKeySendsTheDeclaration(): void
    {
        $key = [
            'type' => 'email', 'key' => 'financeiro@example.com', 'declaredByOwner' => true,
            'matchesCompanyTaxId' => false, 'warning' => 'Quem paga vê o nome do titular.', 'updatedAt' => '2026-12-01T12:00:00.000Z',
        ];
        [$client, $mock] = MockApi::client([MockApi::json(['data' => $key])]);

        $result = $client->companies->setPixKey('c_1', ['type' => 'email', 'key' => 'financeiro@example.com', 'declaredByOwner' => true]);

        self::assertNull($result->error);
        self::assertFalse($result->data['matchesCompanyTaxId']);
        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('PUT', $request->getMethod());
        self::assertSame(['type' => 'email', 'key' => 'financeiro@example.com', 'declaredByOwner' => true], json_decode((string) $request->getBody(), true));
    }

    public function testGetPixKeyIsNullWithoutKey(): void
    {
        [$client] = MockApi::client([MockApi::json(['data' => null])]);

        $result = $client->companies->getPixKey('c_1');

        self::assertNull($result->error);
        self::assertNull($result->data);
    }

    public function testInvoicePixAndManualPayment(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => ['invoiceId' => 'i_1', 'copiaECola' => '000201...6304ABCD', 'amount' => 950.5]]),
            MockApi::json(['data' => ['id' => 'i_1', 'paidAt' => '2026-12-02T10:00:00Z']]),
        ]);

        self::assertSame(950.5, $client->invoices->pix('i_1')->data['amount']);
        $paid = $client->invoices->markPaid('i_1');

        self::assertSame('2026-12-02T10:00:00Z', $paid->data['paidAt']);
        self::assertSame('POST', $mock->getLastRequest()?->getMethod());
        self::assertSame('/v1/invoices/i_1/paid', $mock->getLastRequest()?->getUri()->getPath());
    }

    public function testInvoiceTypeReadsTheNewFields(): void
    {
        $invoice = Invoice::fromArray([
            'viewedAt' => '2026-12-01T09:00:00Z', 'paidAt' => null,
            'explainedError' => ['codigo' => 'E0206', 'mensagem_leiga' => 'CPF inválido', 'campo' => 'tomador.cpf', 'acao' => 'corrigir_campo', 'reconhecido' => true, 'mensagem_original' => null],
        ]);

        self::assertSame('2026-12-01T09:00:00Z', $invoice->viewedAt);
        self::assertNull($invoice->paidAt);
        self::assertSame('corrigir_campo', $invoice->explainedError['acao'] ?? null);
    }

    public function testEmailPreferencesUpdate(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['dasMeiReminder' => false]])]);

        $result = $client->emailPreferences->update(false);

        self::assertFalse($result->data['dasMeiReminder']);
        self::assertSame('{"dasMeiReminder":false}', (string) $mock->getLastRequest()?->getBody());
        self::assertContains('nfse.invoice.viewed', Webhooks::WEBHOOK_EVENTS);
    }
}
