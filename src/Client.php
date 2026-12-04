<?php

declare(strict_types=1);

namespace ArquivixNotas;

use ArquivixNotas\Resources\AccountantPackage;
use ArquivixNotas\Resources\Billing;
use ArquivixNotas\Resources\Certificates;
use ArquivixNotas\Resources\Cnpj;
use ArquivixNotas\Resources\Companies;
use ArquivixNotas\Resources\Credits;
use ArquivixNotas\Resources\Cte;
use ArquivixNotas\Resources\Customers;
use ArquivixNotas\Resources\DpsSequence;
use ArquivixNotas\Resources\FiscalPortal;
use ArquivixNotas\Resources\FiscalProfiles;
use ArquivixNotas\Resources\Health;
use ArquivixNotas\Resources\Imports;
use ArquivixNotas\Resources\IntegrationConnections;
use ArquivixNotas\Resources\IntegrationOperations;
use ArquivixNotas\Resources\IntegrationPayments;
use ArquivixNotas\Resources\Integrations;
use ArquivixNotas\Resources\InvoicePackage;
use ArquivixNotas\Resources\Invoices;
use ArquivixNotas\Resources\Plans;
use ArquivixNotas\Resources\Schedules;
use ArquivixNotas\Resources\EmailPreferences;
use ArquivixNotas\Resources\Devices;
use ArquivixNotas\Resources\ExternalInvoices;
use ArquivixNotas\Resources\NotificationPreferences;
use ArquivixNotas\Resources\ServiceCodes;
use ArquivixNotas\Resources\ServiceFavorites;
use ArquivixNotas\Resources\ServiceTaxProfiles;
use ArquivixNotas\Resources\Webhooks;
use GuzzleHttp\ClientInterface;
use InvalidArgumentException;

/**
 * Entry point of the Arquivix NFS-e SDK.
 *
 * ```php
 * $arquivix = new ArquivixNotas\Client(['api_key' => 'arquivix_live_xxx']);
 * $result = $arquivix->companies->list(limit: 10);
 * if ($result->error !== null) {
 *     // $result->error is a ArquivixApiError: status, code, requestId, details, retryAfter
 * }
 * ```
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api-notas.arquivix.com';

    public readonly Transport $transport;
    public readonly AccountantPackage $accountantPackage;
    public readonly Billing $billing;
    public readonly Certificates $certificates;
    public readonly Cnpj $cnpj;
    public readonly Companies $companies;
    public readonly Credits $credits;
    public readonly Customers $customers;
    public readonly Cte $cte;
    public readonly ServiceCodes $serviceCodes;
    public readonly EmailPreferences $emailPreferences;
    public readonly Devices $devices;
    public readonly ExternalInvoices $externalInvoices;
    public readonly NotificationPreferences $notificationPreferences;
    public readonly DpsSequence $dpsSequence;
    public readonly FiscalPortal $fiscalPortal;
    public readonly FiscalProfiles $fiscalProfiles;
    public readonly Health $health;
    public readonly Imports $imports;
    public readonly IntegrationConnections $integrationConnections;
    public readonly IntegrationOperations $integrationOperations;
    public readonly IntegrationPayments $integrationPayments;
    public readonly Integrations $integrations;
    public readonly InvoicePackage $invoicePackage;
    public readonly Invoices $invoices;
    public readonly Plans $plans;
    public readonly Schedules $schedules;
    public readonly ServiceFavorites $serviceFavorites;
    public readonly ServiceTaxProfiles $serviceTaxProfiles;
    public readonly Webhooks $webhooks;

    /**
     * @param array{
     *     api_key?: string,
     *     base_url?: string,
     *     prefix?: string,
     *     timeout?: float|int,
     *     allow_insecure_http?: bool,
     *     http_client?: ClientInterface
     * } $options
     *
     * @throws InvalidArgumentException on missing api key or invalid base URL.
     */
    public function __construct(array $options = [])
    {
        $apiKey = isset($options['api_key']) && is_string($options['api_key']) && $options['api_key'] !== ''
            ? $options['api_key']
            : self::env('ARQUIVIX_API_KEY');
        if ($apiKey === '') {
            throw new InvalidArgumentException(
                'Arquivix: api_key is required — pass api_key or set ARQUIVIX_API_KEY',
            );
        }

        $baseUrl = isset($options['base_url']) && is_string($options['base_url']) && $options['base_url'] !== ''
            ? $options['base_url']
            : self::env('ARQUIVIX_BASE_URL');
        if ($baseUrl === '') {
            $baseUrl = self::DEFAULT_BASE_URL;
        }

        $this->transport = new Transport([
            'api_key' => $apiKey,
            'base_url' => $baseUrl,
            'prefix' => $options['prefix'] ?? null,
            'timeout' => $options['timeout'] ?? null,
            'allow_insecure_http' => $options['allow_insecure_http'] ?? false,
            'http_client' => $options['http_client'] ?? null,
        ]);

        $this->accountantPackage = new AccountantPackage($this->transport);
        $this->billing = new Billing($this->transport);
        $this->certificates = new Certificates($this->transport);
        $this->cnpj = new Cnpj($this->transport);
        $this->companies = new Companies($this->transport);
        $this->credits = new Credits($this->transport);
        $this->customers = new Customers($this->transport);
        $this->cte = new Cte($this->transport);
        $this->serviceCodes = new ServiceCodes($this->transport);
        $this->emailPreferences = new EmailPreferences($this->transport);
        $this->devices = new Devices($this->transport);
        $this->externalInvoices = new ExternalInvoices($this->transport);
        $this->notificationPreferences = new NotificationPreferences($this->transport);
        $this->dpsSequence = new DpsSequence($this->transport);
        $this->fiscalPortal = new FiscalPortal($this->transport);
        $this->fiscalProfiles = new FiscalProfiles($this->transport);
        $this->health = new Health($this->transport);
        $this->imports = new Imports($this->transport);
        $this->integrationConnections = new IntegrationConnections($this->transport);
        $this->integrationOperations = new IntegrationOperations($this->transport);
        $this->integrationPayments = new IntegrationPayments($this->transport);
        $this->integrations = new Integrations($this->transport);
        $this->invoicePackage = new InvoicePackage($this->transport);
        $this->invoices = new Invoices($this->transport);
        $this->plans = new Plans($this->transport);
        $this->schedules = new Schedules($this->transport);
        $this->serviceFavorites = new ServiceFavorites($this->transport);
        $this->serviceTaxProfiles = new ServiceTaxProfiles($this->transport);
        $this->webhooks = new Webhooks($this->transport);
    }

    private static function env(string $name): string
    {
        $value = getenv($name);

        return is_string($value) ? $value : '';
    }
}
