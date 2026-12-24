# FairTPRM security release policy

Policy revision 2026-12-21.1. This file states the rules a FairTPRM image must meet to be released, how the figures in [ADVISORIES.md](ADVISORIES.md) are counted, and how exceptions work.

## Release checks

Enforced: a release is not published when one of these fails.

| Check | Rule |
|---|---|
| G01 | No advisory of any severity with a fixed version available, in any component. |
| G02 | No Critical or High advisory in a PHP or front-end library, fixed or not. |
| G03 | An exception that has passed its end date no longer covers anything: the advisory it covered fails the check. |
| G04 | The advisory database is at most 3 days old at the check. |
| G13 | The ModSecurity module, built from source, is the newest upstream 2.9.x release. |
| G14 | The published SBOM and advisory report are never 29 or more days old (see "Refresh"). |

Reporting only, not yet enforced: these are evaluated and published with every assessment so their effect can be seen. They do not block a release until they are approved as policy; this file will say so when they are.

| Check | Rule | Result when not met |
|---|---|---|
| G05 | No known-exploited vulnerability (CISA KEV) that is confirmed to apply is left unresolved. | fail |
| G06 | No essential runtime is past a verified support end. | fail |
| G07 | The inventory files, the scan and the image identity agree. | fail, or review when something could not be verified |
| G08 | No KEV match with applicability undecided; no unreviewed Critical or High (NVD) CVE in a package the application starts or loads. | review |
| G09 | The KEV catalog was retrieved within 24 hours; every used package gets distribution security updates; no rating conflict inside one source. | review |
| G10 | Unique Critical and High CVEs do not rise by 5 or more, or by 20 percent with at least 2 more, against a comparable earlier build. | review |
| G11 | No component within 180 days of its support end; no exception within 30 days of expiry. | warning |
| G12 | EPSS scores are available and at most 72 hours old. | warning |

Decision: any failed enforced check gives FAIL. Otherwise an enforced check asking for review gives REVIEW. Otherwise the decision is PASS WITH EXCEPTIONS when an exception was needed, or PASS. `advisories.json` carries the decision in `summary.decision`, the decision with the reporting-only checks included in `summary.decision_with_reporting_gates`, and keeps `summary.result` (`pass` or `fail`) for existing readers: `result` is `pass` only for PASS and PASS WITH EXCEPTIONS.

## Transitional packages

An advisory against an empty transitional package (a package name that owns no file outside its documentation directory and exists only so other packages can depend on it) is reported and not counted under G01: the code is in another package, which is checked under its own name. The rule applies only to names listed in the check itself, and only while the package really is empty in the image.

## Definitions

- **Package advisory match**: one advisory id for one installed component at one version. A CVE in three packages is three matches.
- **Unique CVEs**: distinct CVE ids, written in upper case. Advisories without a CVE id are listed separately and not added to this number.
- **Severity**: shown per source and never merged. The distribution's priority is its own rating for its packages. NVD is the rating in the National Vulnerability Database record, taken from the scanner database; when a record has several CVSS metrics the NVD analyst (Primary) metric is used before a CNA (Secondary) one, then the newest CVSS version. A CVE without an NVD rating is Unknown. For the per-CVE count the highest known rating among the CVE's rows is used.
- **Usage classes** (OS packages): `direct` is started or called by the application; `loaded` is mapped into a running service or linked by a program the application starts; `dependency` is required by a used package; `present` is part of the base system and is not called by the application code; the system itself may still use it (start scripts, the health check, certificates, fonts), so it is not a list of removable packages. "Direct or loaded" is the union by CVE id: a CVE in both classes counts once.
- **Fix status**: `fix-available` (the distribution has published a fixed package for this release and it is not installed), `affected-no-fix` (no fixed package published), `vendor-wont-fix` (the distribution has deferred or declined a fix for this release), `not-applicable-transitional` (see above), `unknown`.
- **Known exploited**: the CVE id is in the CISA Known Exploited Vulnerabilities catalog. A match says the flaw is exploited somewhere, not that this product is exploitable through it.
- **EPSS**: the FIRST estimate of the probability of exploitation activity in the next 30 days, anywhere. Thresholds are strict (greater than) and applied to the unrounded score. It orders review; it never lowers a requirement.
- **Coverage**: how many inventoried components have version evidence that an advisory database can be matched against. Components without it are named in the report.
- **Unavailable and stale**: when a feed cannot be retrieved the report says "unavailable", or "stale" with the time of the last good copy. It never prints zero for something it could not check.

## Refresh

The advisory check runs before every release. Published evidence is never older than 28 days: at 29 days the image is rebuilt with current OS packages, the SBOM and this assessment are regenerated and the release is published again, even when no code changed. Each assessment is kept as a snapshot ([HISTORY.md](HISTORY.md)); a snapshot belongs to one image digest and is never reused for another.

## Exceptions

The rule is to fix, not to except. An exception names one advisory, one component and the check it lifts (G01 or G02), carries a written reason and an end date at most 30 days out, and is published in the report with its expiry. It cannot lift G03, G04 or the identity and freshness checks. An exception that is not needed by any match is listed as unused and never changes a decision.

A risk acceptance is the second kind of entry (check G08, reporting only). It records that an advisory with no fixed version available was reviewed and its risk accepted until the end date, at most 30 days out. It never changes the release decision and never covers an advisory once a fixed version exists: that fails G01 like any other. When it ends, the advisory returns to the review list.

## What customers need

Nothing new. All collection happens when the image is built; an installation needs no scanner, service, API key or outbound connection for any of this. The files in this directory are static.

## Limits

- Usage classes describe packages, not single vulnerable functions.
- Front-end files without a stated version cannot be matched against advisories; they are named in the report.
- The fix status is the one in the scanner database for this release; it does not show whether the distribution has finished triage.
- The image and its CycloneDX file are signed; the other files here are not, and no build attestation is published yet.

## Contact

Questions and reports: the issue tracker of the repository, https://github.com/hackrange/open-fairtprm/issues. For a suspected vulnerability, open an issue asking for a private channel and do not include details in the public issue.
