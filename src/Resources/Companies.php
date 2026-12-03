<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Companies (Prestadores): create, read, update, soft-delete and paginate.
 */
final class Companies
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/companies
     *
     * @param array<string, mixed> $params `CompanyCreateParams` (wire camelCase).
     *
     * @return Result<mixed>
     */
    public function create(array $params): Result
    {
        return $this->http->request('POST', '/companies', json: $params);
    }

    /**
     * GET /v1/companies
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(?int $limit = null, ?string $cursor = null): Result
    {
        return $this->http->list('/companies', ['limit' => $limit, 'cursor' => $cursor], self::plain());
    }

    /**
     * Walk every page of GET /v1/companies.
     *
     * @param array{limit?: int, cursor?: string} $params
     *
     * @throws \ArquivixNotas\ArquivixApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = []): \Generator
    {
        return $this->http->iterate('/companies', $params, self::plain());
    }

    /**
     * GET /v1/companies/{id}
     *
     * @return Result<mixed>
     */
    public function get(string $id): Result
    {
        return $this->http->request('GET', '/companies/' . rawurlencode($id));
    }

    /**
     * PATCH /v1/companies/{id}
     *
     * @param array<string, mixed> $params `CompanyUpdateParams` (wire camelCase).
     *
     * @return Result<mixed>
     */
    public function update(string $id, array $params): Result
    {
        return $this->http->request('PATCH', '/companies/' . rawurlencode($id), json: $params);
    }

    /**
     * DELETE /v1/companies/{id} — 204 yields `new Result(null, null)`.
     *
     * @return Result<mixed>
     */
    public function remove(string $id): Result
    {
        return $this->http->request('DELETE', '/companies/' . rawurlencode($id));
    }

    /** @return \Closure(mixed): mixed */
    /**
     * GET /v1/companies/{id}/revenue-summary — revenue of the year against the regime limit.
     *
     * @param int|null $year without it, the current year.
     *
     * @return Result<mixed> `RevenueSummary` (snake_case): `company_id`, `year`, `regime`, `faturado_ano`,
     *         `por_mes` (12 months), `limite_vigente`, `limite_regra`, `percentual_usado`, `projecao_ano`,
     *         `faixa` (`ok`, `atencao`, `passou` or null), `excesso` (`ate_20`, `acima_20` or null),
     *         `excesso_efeito` and `aviso_ano_anterior` (Portuguese text or null; all three null outside
     *         the MEI), `top_clientes`, `top_servicos`.
     */
    public function revenueSummary(string $id, ?int $year = null): Result
    {
        return $this->http->request('GET', '/companies/' . rawurlencode($id) . '/revenue-summary', query: ['year' => $year]);
    }

    /**
     * GET /v1/companies/{id}/pix-key — the Pix key of the company.
     *
     * @return Result<mixed> `PixKey` (`type`, `key`, `declaredByOwner`, `matchesCompanyTaxId`, `warning`,
     *         `updatedAt`), or null when the company has no key.
     */
    public function getPixKey(string $id): Result
    {
        return $this->http->request('GET', '/companies/' . rawurlencode($id) . '/pix-key');
    }

    /**
     * PUT /v1/companies/{id}/pix-key — the key printed on the notes as a static Pix (no automatic
     * reconciliation). A key that is not the CNPJ of the company needs `declaredByOwner: true`.
     *
     * @param array{type: string, key: string, declaredByOwner?: bool} $params
     * @return Result<mixed> `PixKey`.
     */
    public function setPixKey(string $id, array $params): Result
    {
        return $this->http->request('PUT', '/companies/' . rawurlencode($id) . '/pix-key', json: $params);
    }

    /**
     * DELETE /v1/companies/{id}/pix-key — the notes stop carrying the Pix code.
     *
     * @return Result<mixed> null.
     */
    public function deletePixKey(string $id): Result
    {
        return $this->http->request('DELETE', '/companies/' . rawurlencode($id) . '/pix-key');
    }

    /**
     * GET /v1/companies/{id}/nfe-settings — NF-e/NFC-e settings; `check: "sefaz"` also asks the SEFAZ.
     *
     * @return Result<mixed> `CompanyNfeSettings`.
     */
    public function getNfeSettings(string $id, ?string $check = null): Result
    {
        return $this->http->request('GET', '/companies/' . rawurlencode($id) . '/nfe-settings', query: ['check' => $check]);
    }

    /**
     * PUT /v1/companies/{id}/nfe-settings
     *
     * @param array<string, mixed> $params `UpdateCompanyNfeSettings`.
     *
     * @return Result<mixed> `CompanyNfeSettings`.
     */
    public function updateNfeSettings(string $id, array $params): Result
    {
        return $this->http->request('PUT', '/companies/' . rawurlencode($id) . '/nfe-settings', json: $params);
    }

    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
