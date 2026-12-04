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
            'explainedError' => ['codigo' => 'E0206', 'mensagem_leiga' => 'CPF inválido', 'campo' => 'tomador.cpf', 'tela' => 'nota.cliente', 'onde_corrigir' => 'No formulário da nota, em Cliente', 'acao' => 'corrigir_campo', 'reconhecido' => true, 'mensagem_original' => null],
        ]);

        self::assertSame('2026-12-01T09:00:00Z', $invoice->viewedAt);
        self::assertNull($invoice->paidAt);
        self::assertSame('corrigir_campo', $invoice->explainedError['acao'] ?? null);
        self::assertSame('nota.cliente', $invoice->explainedError['tela'] ?? null);
        self::assertSame('No formulário da nota, em Cliente', $invoice->explainedError['onde_corrigir'] ?? null);
    }

    public function testEmailPreferencesUpdate(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['dasMeiReminder' => false]])]);

        $result = $client->emailPreferences->update(false);

        self::assertFalse($result->data['dasMeiReminder']);
        self::assertSame('{"dasMeiReminder":false}', (string) $mock->getLastRequest()?->getBody());
        self::assertContains('nfse.invoice.viewed', Webhooks::WEBHOOK_EVENTS);
    }

    /**
     * @return array<string, mixed>
     */
    private static function revenueSummary(array $overrides): array
    {
        return array_merge([
            'company_id' => 'c_1', 'year' => 2026, 'regime' => 'MEI', 'faturado_ano' => 64800,
            'por_mes' => array_fill(0, 12, 5400), 'limite_vigente' => 81000, 'limite_regra' => 'MEI: R$ 81.000,00',
            'percentual_usado' => 80, 'projecao_ano' => 64800, 'faixa' => 'atencao',
            'excesso' => null, 'excesso_efeito' => null, 'aviso_ano_anterior' => null,
            'top_clientes' => [], 'top_servicos' => [],
        ], $overrides);
    }

    public function testRevenueSummaryOfAMeiAboveTheLimitCarriesTheExcess(): void
    {
        $efeito = 'Acima de 20% do limite: a empresa deixa de ser MEI desde 1º de janeiro (LC 123/2006, art. 18-A, §7º, III).';
        $aviso = 'Em 2025 o faturamento passou do limite do MEI: a empresa pode não ser mais MEI em 2026.';
        [$client] = MockApi::client([MockApi::json(['data' => self::revenueSummary([
            'faturado_ano' => 102000, 'percentual_usado' => 125.93, 'faixa' => 'passou',
            'excesso' => 'acima_20', 'excesso_efeito' => $efeito, 'aviso_ano_anterior' => $aviso,
        ])])]);

        $result = $client->companies->revenueSummary('c_1', 2026);

        self::assertNull($result->error);
        self::assertSame('acima_20', $result->data['excesso']);
        self::assertSame($efeito, $result->data['excesso_efeito']);
        self::assertSame($aviso, $result->data['aviso_ano_anterior']);
    }

    public function testRevenueSummaryOutsideTheMeiHasNoExcess(): void
    {
        [$client] = MockApi::client([MockApi::json(['data' => self::revenueSummary([
            'regime' => 'Simples Nacional', 'limite_vigente' => 4800000, 'percentual_usado' => 1.35, 'faixa' => 'ok',
        ])])]);

        $result = $client->companies->revenueSummary('c_1');

        self::assertSame('Simples Nacional', $result->data['regime']);
        self::assertNull($result->data['excesso']);
        self::assertNull($result->data['excesso_efeito']);
        self::assertNull($result->data['aviso_ano_anterior']);
    }

    public function testRevenueSummaryOfAMeiCarriesTheNextDas(): void
    {
        $das = ['vencimento' => '2026-12-21', 'competencia' => '2026-11', 'adiado_por' => 'domingo'];
        [$client] = MockApi::client([MockApi::json(['data' => self::revenueSummary(['proximo_das' => $das])])]);

        $result = $client->companies->revenueSummary('c_1');

        self::assertNull($result->error);
        self::assertSame($das, $result->data['proximo_das']);
    }

    public function testRevenueSummaryOutsideTheMeiHasNoNextDas(): void
    {
        [$client] = MockApi::client([MockApi::json(['data' => self::revenueSummary([
            'regime' => 'Lucro Presumido', 'proximo_das' => null,
        ])])]);

        $result = $client->companies->revenueSummary('c_1');

        self::assertNull($result->data['proximo_das']);
    }
}
