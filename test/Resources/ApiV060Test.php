<?php

declare(strict_types=1);

namespace ArquivixNotas\Tests\Resources;

use ArquivixNotas\Tests\Support\MockApi;
use PHPUnit\Framework\TestCase;

/**
 * Payment reminder, devices, push preferences and external invoices (request shape is covered by OperationsTest).
 */
final class ApiV060Test extends TestCase
{
    public function testPaymentReminderRoundTrip(): void
    {
        $reminder = [
            'enabled' => true, 'daysAfterIssue' => 5, 'maxReminders' => 2, 'replyTo' => 'financeiro@example.com',
            'enabledAt' => '2026-12-03T12:00:00.000Z', 'updatedAt' => '2026-12-03T12:00:00.000Z',
        ];
        [$client, $mock] = MockApi::client([MockApi::json(['data' => $reminder])]);

        $result = $client->companies->setPaymentReminder('c_1', ['enabled' => true, 'daysAfterIssue' => 5, 'replyTo' => 'financeiro@example.com']);

        self::assertNull($result->error);
        self::assertSame(2, $result->data['maxReminders']);
        self::assertSame('/v1/companies/c_1/payment-reminder', $mock->getLastRequest()?->getUri()->getPath());
    }

    public function testPaymentReminderDaysOutOfRangeIsAnError(): void
    {
        [$client] = MockApi::client([
            MockApi::json(['statusCode' => 422, 'code' => 'ERROR_PAYMENT_REMINDER_DAYS_INVALID', 'message' => 'Days', 'requestId' => 'r1'], 422),
        ]);

        $result = $client->companies->setPaymentReminder('c_1', ['daysAfterIssue' => 40]);

        self::assertSame(422, $result->error?->status);
        self::assertSame('ERROR_PAYMENT_REMINDER_DAYS_INVALID', $result->error?->code);
    }

    public function testDevicesNeedAPersonNotAnApiKey(): void
    {
        [$client] = MockApi::client([
            MockApi::json(['statusCode' => 403, 'code' => 'ERROR_USER_REQUIRED', 'message' => 'Person only', 'requestId' => 'r2'], 403),
        ]);

        $result = $client->devices->register('fcm-token', 'ios');

        self::assertSame(403, $result->error?->status);
        self::assertSame('ERROR_USER_REQUIRED', $result->error?->code);
    }

    public function testDeviceRegisterAndPreferences(): void
    {
        $push = ['invoiceAuthorized' => true, 'invoiceRejected' => true, 'invoiceViewed' => false, 'invoicePaid' => true, 'dasMeiReminder' => true];
        [$client] = MockApi::client([
            MockApi::json(['data' => ['id' => 'd_1', 'platform' => 'android', 'createdAt' => '2026-12-03T12:00:00Z', 'updatedAt' => '2026-12-03T12:00:00Z']], 201),
            MockApi::json(['data' => ['push' => $push]]),
            MockApi::json(['data' => ['deleted' => true]]),
        ]);

        $device = $client->devices->register('fcm-token', 'android');
        self::assertSame('d_1', $device->data['id']);
        self::assertArrayNotHasKey('token', $device->data);
        self::assertFalse($client->notificationPreferences->update(['invoiceViewed' => false])->data['push']['invoiceViewed']);
        self::assertTrue($client->devices->delete('d_1')->data['deleted']);
    }

    public function testExternalInvoicesAreReadOnly(): void
    {
        $external = [
            'id' => 'x_1', 'type' => 'nfse', 'source' => 'external', 'readOnly' => true, 'notice' => null,
            'companyId' => 'c_1', 'environment' => 'live', 'direction' => 'issued', 'status' => 'authorized',
            'accessKey' => '2304400', 'nfseNumber' => '12', 'issuedAt' => '2026-11-24T13:00:00Z',
            'competenceDate' => '2026-11-24', 'amount' => 150.0, 'providerTaxId' => '11222333000181',
            'providerName' => 'Barbearia', 'takerTaxId' => null, 'takerName' => null, 'serviceCode' => '060101',
            'serviceDescription' => 'Corte', 'cancelledAt' => null, 'importedAt' => '2026-11-25T03:00:00Z',
        ];
        [$client] = MockApi::client([
            MockApi::json(['data' => [$external], 'pagination' => ['limit' => 50, 'hasMore' => false, 'nextCursor' => null]]),
            MockApi::json(['statusCode' => 409, 'code' => 'ERROR_EXTERNAL_INVOICE_READ_ONLY', 'message' => 'Read only', 'requestId' => 'r3'], 409),
        ]);

        $page = $client->externalInvoices->list(['direction' => 'issued']);
        self::assertTrue($page->data['data'][0]['readOnly']);

        $cancel = $client->invoices->cancel('x_1', 'cancelamento pedido pelo tomador');
        self::assertSame(409, $cancel->error?->status);
        self::assertSame('ERROR_EXTERNAL_INVOICE_READ_ONLY', $cancel->error?->code);
    }

    public function testRevenueSummaryByOriginAndOverviewSource(): void
    {
        [$client] = MockApi::client([
            MockApi::json(['data' => ['company_id' => 'c_1', 'year' => 2026, 'origem' => 'externa', 'limite_base' => 'producao', 'faturado_ano' => 300.0, 'faturado_por_origem' => ['arquivix' => 1200.0, 'externa' => 300.0]]]),
            MockApi::json(['data' => ['period' => '7d', 'source' => 'all', 'recentInvoices' => [['id' => 'x_1', 'type' => 'nfse', 'source' => 'external', 'readOnly' => true]]]]),
        ]);

        $summary = $client->companies->revenueSummary('c_1', 2026, 'externa');
        self::assertEquals(['arquivix' => 1200, 'externa' => 300], $summary->data['faturado_por_origem']);
        self::assertSame('producao', $summary->data['limite_base']);
        $overview = $client->invoices->overview(null, 'all');
        self::assertSame('external', $overview->data['recentInvoices'][0]['source']);
    }
}
