# Changelog

## Unreleased

### Docs

- README (en/pt-BR), AI agents (MCP) section: 24 tools now return a preview with `confirmation_token` first; `schedule_update`, `schedule_cancel`, `nfe_correct` and `nfe_settings_update` joined the list. Another token or changed arguments return `CONFIRMATION_INVALID`. Third-party text in MCP results is listed in `_meta["arquivix/untrusted_fields"]`; treat it as data. MCP-only change: REST contract and SDK code unchanged.
- README (en/pt-BR): "First invoice in 5 steps" block for MCP agents. Call `company_fiscal_status` first and follow its new `next_step` (`{ code, message, tools }`, `null` only when nothing is pending; codes `company_blocked`, `company_setup_incomplete`, `certificate_missing`, `certificate_expired`, `invoice_in_review`, `service_code_missing`, `ready_first_invoice`; not in `company_list`/`company_get`; NFS-e only). Also fixes a missing comma in the confirmation paragraph.

## 0.9.0 (2026-12-17)

REST contract unchanged (0.8.0, 150 operations).

### Added

- Webhook signature with timestamp, `Webhooks::verifySignatureV1($rawBody, $timestamp, $signature, $secret, $toleranceSeconds = 300, $now = null)`. The verifier checks `X-Arquivix-Timestamp` and `X-Arquivix-Signature-V1: v1=<hex>`, the HMAC-SHA256 of `<timestamp>.<raw body>`. It rejects a timestamp more than 5 minutes (300 s, adjustable) away from the clock in either direction, a header outside `v1=` + 64 lowercase hex, and compares in constant time. Tested with the shared vector (`whsec_test_123`, timestamp `1797528000`).

### Deprecated

- `Webhooks::verifySignature` (`@deprecated`): `X-Arquivix-Signature: sha256=<hex>` signs the body only, with no timestamp, so it does not stop replays. The API keeps sending it until 2027-06-30; move to the v1 verifier.

### Docs

- README (en and pt-BR): the AI agents (MCP) section now covers the three ways to connect: sign in with the account (OAuth), the API key in the `Authorization: Bearer` or `X-API-Key` header (never in the URL; start with the test key) and the local program `npx -y arquivix-notas-mcp`. Server name `arquivix`; config for each assistant at <https://notas.arquivix.com/en/connect>.
- README (en and pt-BR): the AI agents (MCP) section now says the agent confirms an action with `confirm: true` plus the `confirmation_token` from the preview, after the person's yes (MCP server change of 2026-12-17; REST contract 0.8.0 and types unchanged).
- README (en and pt-BR): the webhook verification example uses the v1 verifier; the pt-BR README gains that section.

## 0.8.0 (2026-12-04)

Follows the public API contract of `spec/openapi.json` (150 operations; `info.version` 0.8.0). Every change is additive.

### Added

- `integrationConnections->update($id, $issueOnPayment)` (`PATCH /integrations/connections/{id}`): `false` (the default for a new connection) marks as paid the authorized NFS-e already issued and never issues; `true` issues an invoice per paid sale. Turning it on in live answers `409 ERROR_INTEGRATION_ISSUE_ON_PAYMENT_LOCKED` (Test only for now, Production coming soon). `integrationConnections->create()` takes `issueOnPayment` too.
- The connection carries `issueOnPayment` and `credentialHints` (last 4 characters of each secret you gave, null when shorter than 12; a secret is never returned whole); an operation carries `paymentMatch` (`matched`, `already_paid`, `ambiguous`, `unmatched`, `undone` or null; an open string) and `paidInvoiceId`.
- `integrationPayments->listUnmatched($environment, $limit)` (`GET /integrations/payments/unmatched`): payments that marked no invoice, with `candidates`.
- `integrationOperations->matchPayment($id, $invoiceId)` (`POST /integrations/operations/{id}/match`). Errors `409 ERROR_PAYMENT_NOT_PENDING`, `ERROR_PAYMENT_INVOICE_INVALID`, `ERROR_PAYMENT_INVOICE_ALREADY_PAID`; `resolve` and `completeCustomer` of a payment answer `409 ERROR_OPERATION_IS_PAYMENT`.

### Changed

- `spec/openapi.json` follows the API contract 0.8.0.

## 0.7.0 (2026-12-04)

Follows the public API contract of `spec/openapi.json` (147 operations; `info.version` 0.7.0). Every change is additive.

### Added

- Due date and reminder per NFS-e: `invoices->setPaymentTerms($id, ?string $dueDate, ?bool $reminder)` (`PUT /invoices/{id}/payment-terms`, body `{dueDate, reminder}`, both required and nullable: null removes the date or follows the company reminder). Errors `409 ERROR_INVOICE_NOT_PAYABLE` and `422 ERROR_PAYMENT_DUE_DATE_INVALID`.
- `Invoice` carries `paymentDueDate` and `paymentReminder`.
- `invoices->list()` and `iterate()` take `payment` (`receivable`, `viewed`, `paid`); the overview `counts` carry `receivable`.
- `invoices->pix()` carries `unavailable` (`{code, message}` or null): why a note goes without a Pix when the amount is in doubt.
- Service tax profiles carry the INSS withholding of the Simples Nacional Anexo IV (`inssWithholding`, `inssWithholdingService`, `inssWithholdingWaiver`) and the applicability `inssWithholding`; they travel as arrays, unchanged.
- `companies->revenueSummary()` documents `proximo_das`: the next DAS-MEI of a MEI (`vencimento` YYYY-MM-DD, `competencia` YYYY-MM, `adiado_por` `sábado` | `domingo` | `feriado nacional` | null). Null outside the MEI.

### Changed

- The vendored contract follows the API again (`info.version` 0.7.0, 147 operations): `MunicipalityAgreement` status may be `no_national_issuer` (the municipality is not set up for the national issuers, E0039), and the descriptions of the calculation `pendencias` and of the agreement status were updated. The SDK keeps any status it does not know yet as it came. The contract notes `spec/CHANGELOG.md` and `spec/README.md` were added, and the README states the contract 0.7.0 with 147 operations.

## 0.6.0 (2026-12-03)

Follows the public API contract of `spec/openapi.json` (146 operations; `info.version` 0.6.0). Every change is additive.

### Added

- `explainedError` carries `tela` (the panel screen where the field is fixed: `nota.cliente`, `nota.servico`, `nota.data`, `empresa`, `empresa.numeracao`, `empresa.certificado` or null) and `onde_corrigir` (where to fix it, in plain Portuguese); `acao` may be `falar_com_suporte`.
- `companies->revenueSummary()` carries `limite_base` (`producao`): the limit fields count only production notes.
- Payment reminder: `companies->getPaymentReminder|setPaymentReminder` (`/companies/{id}/payment-reminder`, `PaymentReminder`). Errors `ERROR_PAYMENT_REMINDER_DAYS_INVALID` and `ERROR_PAYMENT_REMINDER_REPLY_TO_INVALID`.
- NFS-e issued elsewhere, read only: `externalInvoices->list|iterate|get` (`/external-invoices`, `ExternalInvoice`). Cancelling or replacing one answers `409 ERROR_EXTERNAL_INVOICE_READ_ONLY`.
- `invoices->overview($period, $source)` (`arquivix`, `all`, `external`); the answer brings `source`.
- `companies->revenueSummary($id, $year, $origem)` (`todas`, `arquivix`, `externa`); the answer brings `origem` and `faturado_por_origem`.
- Push: `devices->register|delete` (`/devices`) and `notificationPreferences->get|update` (`/notification-preferences`). A signed-in person only: an API key answers `403 ERROR_USER_REQUIRED`.

## 0.5.0 (2026-12-03)

Follows the public API contract of `spec/openapi.json` (138 operations, 51 webhook events; `info.version` 0.5.0).

### Added

- Revenue summary: `excesso` (`ate_20`, `acima_20` or null), `excesso_efeito` and `aviso_ano_anterior` (Portuguese text or null) for a MEI above the limit (LC 123/2006, art. 18-A, §7º); all three are null outside the MEI.
- Pix, static by the company key, with no automatic reconciliation (a note is marked paid by hand): `companies->getPixKey|setPixKey|deletePixKey` (`/companies/{id}/pix-key`), `invoices->pix|markPaid|unmarkPaid` (`GET /invoices/{id}/pix`, `POST` and `DELETE /invoices/{id}/paid`).
- E-mail preferences (`GET`/`PUT /email-preferences`, `dasMeiReminder`): `emailPreferences->get|update`.
- Invoice fields: `Invoice::$viewedAt|$paidAt|$explainedError`.
- Webhook event `nfse.invoice.viewed`.

### Changed

- `serviceCodes->suggest` is part of the contract now; it is no longer a preview.

## 0.4.0

Aligns the SDK with API contract 0.4.0 (129 operations, 50 webhook events). NF-e, NFC-e and CT-e work in homologação (test) only for now; NFS-e is in production.

### Added

- `companies->revenueSummary($id, $year)`: revenue of the year against the MEI or Simples Nacional limit (snake_case `RevenueSummary`).
- `companies->getNfeSettings` / `updateNfeSettings`, `certificates->procurador`, `dpsSequence->check` / `confirm`.
- NF-e and NFC-e on `invoices`: `validate`, `getByExternalId`, `resubmit`, `correct`, `discard`, `sync`, `eventXml`, `numbering`, `numberGaps`, `createInutilization`, `listInutilizations`, `inutilizationXml`; `create` takes the NF-e/NFC-e body with `type`; `pdf($id, $layout)` takes `80mm` or `a4`.
- `cte`: the 13 CT-e operations.
- `integrationOperations`: `listPending`, `get`, `ignore`, `resolve`.
- New filters: `invoices->list` `type` and `origin`; `schedules->list`/`listRuns` `type`; `serviceFavorites->list($companyId, $kind)`; `webhooks->deliveries->list(..., $invoiceId, $documentId, $eventType, $status)`.
- `Webhooks::WEBHOOK_EVENTS` has 50 events.
- `serviceCodes->suggest` (preview): follows `GET /service-codes/suggest`, not in the published contract yet; until it is, the API may answer `404`.

### Docs

- README.pt-BR.md.
- README: "AI agents (MCP)" section with the one-line connection for Claude Code and Cursor, a sample prompt and the link to the prompt recipes.

## 0.3.0

Follows the public API contract 0.3.0 ([openapi.json](https://notas.arquivix.com/openapi.json), 94 operations). The contract is vendored at `spec/openapi.json` and a test checks that every operation has an SDK method.

### Breaking

- **Plan slugs.** `developer`, `growth`, `scale` and `volume` are gone. The slugs are now `free`, `solo`, `equipe`, `empresa` and `escala`. Treat the slug as an open string.
- **`invoices->create()` with `options.type` `SCHEDULE`** answers with the schedule that was created (snake_case fields), not an invoice. `RECURRING` is new and behaves the same way. Use `Types\Schedule::isSchedule($result->data)` to tell the two answers apart, and `schedules->listRuns()` to follow the runs.
- **`credits->balance()`** no longer has `overageUnits` and `overageAmountCents` (there is no overage billing). New fields: `planRemaining` and `avulsoBalance`; `balance` includes the loose notes. `Types\CreditBalance` lost `tenantId`, `overageUnits` and `overageAmountCents` and gained `planRemaining` and `avulsoBalance`; `balance` and `hardLimit` are now `int`.
- **`billing->plan()`**: `usage.overage_units` and `usage.overage_amount_cents` are gone; new `usage.avulso_balance` and `subscription.stripe_portal_available`, `stripe_subscription`, `pix_subscription`. A workspace without a plan gets a 404 with `code: "ERROR_NO_PLAN_ASSIGNED"`.
- **Credit purchase preview** is now `GET /credits/purchase/preview?units=N`: `credits->previewPurchase($units)`.
- **Webhooks and environments.** A webhook created with a key belongs to that key's environment. A `arquivix_test_` key can no longer reach live webhooks, and webhook URLs that resolve to private networks are refused by the API.
- **`invoicePackage->summary()`**: `total` is a decimal string such as `"1234.50"` (was a number); `Types\PackageSummary::$total` is now `string`.
- **`companies->update()`**: `taxId` is no longer accepted (the CNPJ cannot be changed).
- **`invoices->sendEmail()`** has a new last parameter, `$email`, to send to another address. Positional calls keep working.

### Contract details

- Nullable fields: company `tradeName`, address fields, `municipalReg`, `defaultServiceCode` and tax rates; invoice `emailStatus`, `lastEmailStatus`, `cancellationReason`, `portalFlag`; `classification`, `applicability` and `calculation` of `invoices->calculate()`.
- `invoices->createBatch()`: `results[].error.details` is a list of issues or an object.
- `nfseNumber`, `dpsNumber` and `DpsSequence::$lastNumber` are integers (int64, at least 1).
- `invoices->sendEmail()` and `imports->emit()` send no body when called without parameters.
- `billing->plan()`: `stripe_subscription` is a boolean and `pix_subscription` an object or null.

### Added

- Public plans catalog (no API key needed): `plans->list()` and `plans->get()` answer `PlanPrice` and take an optional `$cycle` (`monthly` or `annual`).
- Customers: `customers->search/iterate/get/update/remove`, `cnpj->lookup`, `serviceFavorites->list/create/remove`.
- Accountant package: `accountantPackage->get/update/send/listSends`, `invoicePackage->summary/download` (monthly ZIP).
- Invoices: `substitute` (with idempotency key), `overview`, `review`, `list` filter `customerTaxId`, `sendEmail` to another address.
- Schedules: `schedules->list/iterate/get/update/pause/resume/cancel/listRuns`.
- Imports: `imports->start` (multipart), `list`, `get`, `emit`, `listRows`, `iterateRows`, `updateRow`, `discard`, `downloadTemplate`, `downloadErrors`.
- Company setup: `fiscalProfiles->list/upsert/approve`, `serviceTaxProfiles->list/create/update/remove/approve`, `dpsSequence->get/set`.
- Integrations: `integrations->listProviders`, `integrationConnections->*` (create, list, get, validate, updateCredentials, activate, pause, disconnect, listRules, replaceRules, listEvents, listOperations), `integrationOperations->completeCustomer/retry`.
- `credits->previewPurchase`, `fiscalPortal->status`.
- Wire types: `SavedCustomer`, `CnpjProfile`, `ServiceFavorite`, `AccountantSettings`, `AccountantSend`, `PackageSummary`, `DpsSequence`, `PurchasePreview`, `PortalStatus`, `ImportJob`, `ImportRow`, `Schedule`, `ScheduleRun`.
- Webhook event `nfse.invoice.taker_rejected` (12 events, same as the contract).
- `User-Agent: arquivix-notas-php/<version>` on every request.
- Release workflow: a `v*` tag runs the checks and creates the GitHub release.

### Changed

- `Types\Invoice` has `substitutesInvoiceId`, `substitutionDescription` and `portalFlag`; `Types\InvoiceEvent` has `source`, `portalEvent` and `portalNsu`; `Types\Webhook` has `environment`.
- Documentation of the invoice fields: `documentsReadyAt`, `documentsStatus`, `emailStatus`, `stage`, `lastEmailStatus`, `lastEmailSentAt`. The ten invoice statuses are the ones of the contract.
- Tests: every operation of the contract is called against a mocked HTTP layer (method, path, query, body, `x-api-key`, `Idempotency-Key`).

## 0.2.0

First version.
