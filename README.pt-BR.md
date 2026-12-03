# arquivix-notas (PHP)

**SDK em PHP (8.2+, Guzzle 7) para a API do [Arquivix Notas](https://notas.arquivix.com).** Cadastre empresas, calcule impostos, emita notas, acompanhe por webhook e baixe PDF e XML. English: [README.md](README.md).

Situação: a NFS-e está em produção. NF-e, NFC-e e CT-e funcionam por enquanto só em homologação (teste); a produção vem em breve. Regimes: MEI e Simples Nacional.

Contrato: OpenAPI 0.4.0, 129 operações, cópia em [`spec/openapi.json`](spec/openapi.json). Toda operação tem método, e o teste de cobertura confere. A lista completa de recursos e métodos está no [README.md](README.md).

## Instalação

```bash
composer require chapzin/arquivix-notas
```

## Primeiros passos

Comece com uma chave `arquivix_test_...`: as notas emitidas com ela não têm valor fiscal.

```php
$arquivix = new \ArquivixNotas\Client(); // lê ARQUIVIX_API_KEY

$result = $arquivix->companies->list(limit: 10);
if ($result->error !== null) {
    echo $result->error->code, ' ', $result->error->status, ' ', $result->error->requestId;
}
```

## Faturamento do ano e limite do MEI

```php
$resumo = $arquivix->companies->revenueSummary($empresaId, 2026)->data;
// $resumo['faturado_ano'], $resumo['limite_vigente'], $resumo['percentual_usado'],
// $resumo['faixa'], $resumo['por_mes'] (12 meses)
```

Soma as NFS-e autorizadas do ano pela data de competência e compara com o limite do regime. Sem o ano, usa o ano corrente. `faixa` vale `ok`, `atencao` (a partir de 80% do limite), `passou` ou nulo quando não há limite.

## NF-e, NFC-e e CT-e (homologação)

```php
$arquivix->companies->getNfeSettings($empresaId, 'sefaz');
$validacao = $arquivix->invoices->validate($corpoNfe); // simulação, nada é emitido
$aceita = $arquivix->invoices->create($corpoNfe, 'pedido-1');
$pronto = $arquivix->cte->readiness($empresaId);
```

Uma chave de produção recebe `NFE_PRODUCTION_DISABLED` enquanto a produção não for liberada.

## Sugestão de código de serviço (prévia)

`serviceCodes->suggest` segue a rota `GET /service-codes/suggest`, que ainda não está no contrato publicado; até entrar, a API pode responder `404`.

```php
$dados = $arquivix->serviceCodes->suggest('criação de sites', $empresaId)->data;
// $dados['candidatos'][0]['cTribNac'], ['descricao'], ['confianca']; $dados['aviso_mei'] para empresa MEI
```
