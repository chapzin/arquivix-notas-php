<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Service code suggestion (preview): `GET /service-codes/suggest` is not in the published
 * contract yet; until it is, the API may answer `404`.
 */
final class ServiceCodes
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/service-codes/suggest
     *
     * @return Result<mixed> array{candidatos: list<array{cTribNac: string, item_lc116: string,
     *         descricao: string, motivo: string, confianca: string}>, aviso_mei: array{ocupacao: string,
     *         mensagem: string, fonte: string}|null}
     */
    public function suggest(string $q, ?string $companyId = null): Result
    {
        return $this->http->request('GET', '/service-codes/suggest', query: ['q' => $q, 'company_id' => $companyId]);
    }
}
