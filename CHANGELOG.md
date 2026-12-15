# Changelog

## 0.2.3 - 2026-12-15

- Extended the bundled, unofficial unit alias list used by `UnitCodeList::fromLabel()` and `UnitCodeList::unit()`: area and volume units (`dm2`, `mm3`, `in2`, ...), flow and density, more electrical and frequency units, `°F`, `µg`, `mol`, `pb`, `bit`, half year, pages, and a set of stock and packaging terms for materials (`bubon`, `trubka`, `kotúč`, `europaleta`, `ibc`, ...). Previously unknown labels now resolve; no existing alias changed its code.

## 0.2.2 - 2026-12-14

- Re-release of 0.2.1 content. The repository history was rewritten after 0.2.1 was published, so the `v0.2.1` tag no longer matches the reference Packagist recorded. Packagist versions are immutable; use 0.2.2. There are no functional changes compared to 0.2.1.

## 0.2.1 - 2026-12-02

- Updated the bundled Peppol BIS Billing validation rules to 3.1.0 (release `2026-11`, mandatory from 2027-02-22). OpenPeppol publishes no versioned URL for this release, so the source is pinned by SHA-256. It no longer ships 17 inferred cardinality rules that only repeat 1..1 constraints of the UBL 2.1 schema (still enforced by local XSD validation), makes `DE-R-T02` fatal and removes `GR-R-001-5`. Slovak rules `SK-R-001` to `SK-R-007` are unchanged and remain warnings; the release notes say they become fatal in the May 2027 release. Local validation results can change.
- Updated the bundled Peppol Billing supplementary code lists: ICD gains `0249` to `0251` and VATEX gains 18 Spanish `VATEX-ES-*` codes. EAS, ISO 4217 and UN/ECE are unchanged.
- Updated the Peppol participant identifier schemes to OpenPeppol eDEC 9.8, which adds `9960` (`TW:UBN`).
- Validation rule guidance links now point to `https://test-docs.peppol.eu/poacc/billing/3.0/rules/...`, because a versioned path does not exist for 3.1.0.

## 0.2.0 - 2026-11-29

- Added the opt-in `Core\Documents\Preparation\PreparationPipeline`: it runs the document load, local UBL validation, recipient Discovery and provider validation steps in ordered groups and returns one immutable `PreparationReport`; steps write into a `PreparationReportBuilder`. The sending adapters do not run it.

## 0.1.0 - 2026-11-27

First release.

- SAPI-SK, Peppol Gateway and Integrator API clients with typed Core contracts: sending, receiving, tracking, discovery, webhook registration and Integrator account management.
- OAuth token handling, cURL transport with retry, circuit breaker, backpressure, execution locks and redacted logging. Document submission is never retried automatically.
- UBL 2.1 Invoice and CreditNote reader, writer and draft models; local XSD, Peppol Billing and Schematron validation (Java 11+); bundled code lists.
- Webhook event mapping with a host-supplied signature verifier.
- `FailureClassifier` for retry decisions and `Testing\FakeSapiClient` for offline host tests.
- Optional Laravel bridge (Laravel 5.6 and 8.83 to 13): named clients, encrypted token cache, shared locks, `php artisan efaktura:check`, and `vendor:publish --tag=efaktura-connector-config`.

Requires PHP 7.4 or newer.
