<?php

declare(strict_types=1);

namespace ArquivixNotas\Resources;

use ArquivixNotas\Result;
use ArquivixNotas\Transport;

/**
 * Registration data of a CNPJ (company name, address, situation, Simples/MEI).
 */
final class Cnpj
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/cnpj/{cnpj} — digits only (14). Errors use the codes `ERROR_CNPJ_INVALID`
     * (400/422) and `ERROR_CNPJ_LOOKUP_UNAVAILABLE` (the registry did not answer).
     *
     * @return Result<mixed> `CnpjProfile`: active, address, legalName, mei, municipalityCode,
     *         simples, situation, tradeName.
     */
    public function lookup(string $cnpj): Result
    {
        return $this->http->request('GET', '/cnpj/' . rawurlencode($cnpj));
    }
}
