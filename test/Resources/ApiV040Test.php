<?php

declare(strict_types=1);

namespace ArquivixNotas\Tests\Resources;

use ArquivixNotas\Tests\Support\MockApi;
use PHPUnit\Framework\TestCase;

/**
 * Behavior added by contract 0.4.0 (request shape is covered by OperationsTest).
 */
final class ApiV040Test extends TestCase
{
    public function testRevenueSummaryWithoutYearSendsNoQueryAndKeepsSnakeCase(): void
    {
        $summary = [
            'company_id' => 'c_1', 'year' => 2026, 'regime' => 'mei', 'faturado_ano' => 65000.5,
            'por_mes' => array_fill(0, 12, 0), 'limite_vigente' => 81000, 'limite_regra' => 'MEI',
            'percentual_usado' => 80.2, 'projecao_ano' => 70000, 'faixa' => 'atencao',
            'top_clientes' => [['nome' => 'Cliente', 'total' => 1000]],
            'top_servicos' => [['codigo' => null, 'descricao' => 'Site', 'total' => 1000]],
        ];
        [$client, $mock] = MockApi::client([MockApi::json(['data' => $summary])]);

        $result = $client->companies->revenueSummary('c_1');

        self::assertNull($result->error);
        self::assertSame('atencao', $result->data['faixa']);
        self::assertCount(12, $result->data['por_mes']);
        self::assertSame('', $mock->getLastRequest()?->getUri()->getQuery());
    }

    public function testServiceCodeSuggestIsAPreviewOutsideTheContract(): void
    {
        $answer = [
            'candidatos' => [['cTribNac' => '010701', 'item_lc116' => '1.07', 'descricao' => 'Suporte', 'motivo' => 'texto', 'confianca' => 'alta']],
            'aviso_mei' => null,
        ];
        [$client, $mock] = MockApi::client([MockApi::json(['data' => $answer])]);

        $result = $client->serviceCodes->suggest('criação de sites', 'c_1');

        self::assertNull($result->error);
        self::assertSame('010701', $result->data['candidatos'][0]['cTribNac']);
        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('/v1/service-codes/suggest', $request->getUri()->getPath());
        parse_str($request->getUri()->getQuery(), $query);
        self::assertSame(['q' => 'criação de sites', 'company_id' => 'c_1'], $query);
    }

    public function testDpsConfirmWithoutNumberSendsNoBody(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['series' => '00001', 'lastNumber' => 3]])]);

        $client->dpsSequence->confirm('c_1');

        self::assertSame('', (string) $mock->getLastRequest()?->getBody());
    }
}
