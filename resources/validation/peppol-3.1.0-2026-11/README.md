# Peppol BIS Billing Schematron 3.1.0

This directory contains the unmodified official UBL Schematron source for OpenPeppol's BIS Billing 3.1.0 ("2026 November Release") and the XSLT compiled from that source. The official release notes give a publication date of 2026-11-23 and mandatory use from 2027-02-22. The matching GitHub release `3.1.0` of `OpenPEPPOL/peppol-bis-invoice-3` was created on 2026-12-02.

The source was downloaded from OpenPeppol's [current Billing 3.0 artifact](https://test-docs.peppol.eu/poacc/billing/3.0/files/PEPPOL-EN16931-UBL.sch) (its first line says "2026 November release 3.1.0"). OpenPeppol publishes no versioned URL for this release, and `files/` always serves the latest one, so the source is pinned by its SHA-256: `6436303F7A2C1A4BF5EDDD5C89FB0C60E2D563CD725F2AB12B2FD5AD98680AD6`. Do not rely on the URL; verify the hash.

The release is identified here as `2026-11`. This release replaces the earlier 3.0.22 (`2026-Q4-MR`) set, whose source had SHA-256 `907FEAE87454F181CF364DA757A4E33D7C48AD9B72EF316601B364696524B230`; the removed files remain available in git history.

Changes relevant to this connector, taken from the official release notes and the diff against 3.0.22:

- Slovak rules `SK-R-001` through `SK-R-007` are unchanged and remain warnings; the release notes say they become fatal in the May 2027 release.
- Invoice type code 384 is documented as available for Germany and Slovakia.
- `DE-R-T02` becomes fatal; Greek rule `GR-R-001-5` is removed; several rule texts change from "must"/"should" to `MUST`/`SHOULD` without changing the checks.
- 17 inferred mandatory-cardinality rules (`PEPPOL-EN16931-R140`, `R147`, `R157`, `R163`, `R171`, `R180`, `R198`, `R201`, `R209`, `R216`, `R226`, `R232`, `R236`, `R243`, `R251`, `R266`, `R269`) are not shipped, because they only repeat a 1..1 constraint of the UBL 2.1 schema that the local XSD validation already enforces.
- The package's EN 16931 validation artefacts are version 1.3.17, matching the CEN artefacts the connector runs from `../cen-1.3.17/`.
- The ICD (`0249`-`0251`) and VATEX (18 Spanish codes) code lists grew; see `resources/code-lists/peppol-billing-3.0-2026-11.json`.

`PEPPOL-EN16931-UBL.xsl` was compiled from the `.sch` file with SchXslt 1.10.1 (`2.0/pipeline-for-svrl.xsl` from `schxslt-1.10.1-xslt-only.zip`) and the package's Saxon-HE 12.10 runtime. The compiler distribution SHA-256 is `E141FABD4804A0EA527945DC7253DD38F9EF8957D9B219B94E13D16859CFF7F0`. Recompiling the 3.0.22 source with this setup reproduced the committed 3.0.22 XSLT apart from `dct:created` timestamps. The XSLT is generated; do not edit it by hand. EUPL 1.2 and SchXslt's MIT license are retained in this directory.

See the [official release notes](https://test-docs.peppol.eu/poacc/billing/3.0/release-notes/) and [validation resources guide](../README.md).
