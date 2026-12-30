# FairTPRM v3.1.0 security assessment

## 1. Release and decision

| Item | Value |
|---|---|
| Image | `fairtprm:v3.1.0` |
| Image digest | `sha256:b43b0031bd21ed3577f70b9c8787f78666da6043ea53cae550794e5fe6256048` |
| Registry digest | `dockerregistry.fairtprm.com/fairtprm@sha256:b43b0031bd21ed3577f70b9c8787f78666da6043ea53cae550794e5fe6256048`, `fairtprm-local@sha256:b43b0031bd21ed3577f70b9c8787f78666da6043ea53cae550794e5fe6256048` |
| Platform and OS | linux/amd64, Ubuntu 26.04 |
| Image built / assessed (UTC) | 2026-12-30T14:39:14Z / 2026-12-30T14:42:43Z |
| Advisory database | built 2026-12-30T06:20:26Z (grype 0.124.0) |
| Policy revision | 2026-12-21.1 ([SECURITY-POLICY.md](SECURITY-POLICY.md)) |
| **Decision** | **PASS** under the enforced release checks |
| Checks in reporting mode | REVIEW: 3 checks that are not yet enforced ask for attention (G08, G09, G11); they do not change the decision |
| Patches available today | 0 package matches have a fixed package published by Ubuntu and not installed |
| Known exploited (CISA KEV) | 0 CVEs matched (catalog 2026.12.29, retrieved 2026-12-30T14:06:58Z) |
| Open advisories | 1117 package matches, 237 unique CVEs, none with an applicable fix to install |
| Exceptions in use | 16 |
| Next customer action | None required. Confirm that your installed image digest is the one above (section 9). |

## 2. Executive summary

| Measure | Value |
|---|---|
| Inventory components | 409 (341 OS packages, 9 PHP libraries, 59 front-end libraries and fonts) |
| Package advisory matches | 1117 |
| Unique CVEs | 237 |
| Advisories without a CVE id | 0 |
| Unique CVEs by Ubuntu priority | Critical 0, High 0, Medium 224, Low 10, Negligible 3, Unknown 0 |
| Unique CVEs by NVD | Critical 5, High 43, Medium 162, Low 24, Negligible 1, Unknown 2 |
| Direct or loaded OS packages | 878 package matches, 227 unique CVEs (NVD: 5 Critical, 43 High) |
| Fix available and not installed | 0 package matches, 0 unique CVEs, 0 package upgrades |
| Known exploited (CISA KEV) | 0 unique CVEs, 0 in direct or loaded packages |
| EPSS above 1% / 10% / 50% | 15 / 0 / 0 of 235 scored CVEs (retrieved 2026-12-30T14:06:58Z) |
| PHP and front-end library matches | 0 PHP, 0 front-end |
| Exceptions | 16 in use, 3 unused, 19 expiring within 30 days, 0 expired |
| Evidence freshness | advisory database built 2026-12-30T06:20:26Z; KEV retrieved 2026-12-30T14:06:58Z; EPSS retrieved 2026-12-30T14:06:58Z |

## 3. How to read this report

This report describes the image identified by the digest above. A single CVE can appear in several installed packages. We count it once in the unique CVE total and separately for each matching package. Package usage (direct, loaded, dependency, present) helps us prioritize review. Whether FairTPRM is affected also depends on the installed revision, the fixes Ubuntu has applied and how the feature is used.

A passing result means this build met the published release policy at the stated time. Open advisories, approved exceptions and limits on our evidence remain visible below. Compare your installed image digest with the assessed digest before applying these results to your deployment.

Two severity columns are shown and never merged. **Ubuntu priority** is the rating the distribution gives each CVE for its own packages (source: `ubuntu:distro:ubuntu:26.04`). **NVD** is the CVSS rating in the National Vulnerability Database record. They differ because Ubuntu rates how urgent a fix is for the package as it builds and ships it, while NVD scores the flaw in general, for any product that contains the code. A CVE without an NVD rating is shown as Unknown; no other source is substituted.

Definitions, thresholds and the full method are in [SECURITY-POLICY.md](SECURITY-POLICY.md) and [README.md](README.md). Every row behind every count is in [advisories.json](advisories.json).

## 4. Release checks

Checks marked *enforced* decide the release. Checks marked *reporting only* are evaluated and shown, and are not yet enforced: they cannot block a release until they are approved as policy.

| Check | What it requires | Mode | Result | Count | Detail | Exceptions |
|---|---|---|---|---|---|---|
| G01 | No advisory with a fixed version available, any severity, any component | enforced | PASS | 0 | no installed component has a fixed version available | none |
| G02 | No Critical or High advisory in a PHP or front-end library, fixed or not | enforced | PASS | 0 | no Critical or High advisory matches a PHP or front-end library | none |
| G03 | Every exception in use is still valid | enforced | PASS | 0 | 16 in use, 3 unused, 0 expired | none |
| G04 | Advisory database at most 3 days old | enforced | PASS | 0 | built 2026-12-30T06:20:26Z, 0 whole days before the check | none |
| G05 | No applicable known-exploited (CISA KEV) vulnerability left unresolved | reporting only, not yet enforced | PASS | 0 | no KEV entry is confirmed applicable; 0 matched by CVE id (see G08) | none |
| G06 | No essential runtime past its support end | reporting only, not yet enforced | PASS | 0 | no runtime is past a verified support end; 2 rows have no verified date | none |
| G07 | Inventory, scan and image identity agree | reporting only, not yet enforced | PASS | 0 | SBOM, reachability report, archive components and the local image name the same image | none |
| G08 | No unreviewed known-exploited match, and no unreviewed Critical or High (NVD) in packages the application runs or loads | reporting only, not yet enforced | REVIEW | 8 | 0 KEV matches with applicability not yet decided; 8 Critical or High CVEs (NVD) in direct or loaded packages without a recorded review; 40 more with the risk accepted for a limited time (see the exception register) | none |
| G09 | Mandatory intelligence complete and component coverage known | reporting only, not yet enforced | REVIEW | 1 | used packages without distribution security updates: libzip5 | none |
| G10 | No jump in unique Critical and High CVEs against a comparable earlier build | reporting only, not yet enforced | PASS | 0 | Critical and High (NVD): 48 now, 48 at 20261228T163707Z-8305678aa5ae (image changed (same tag, new digest)) | none |
| G11 | No component within 180 days of support end, no exception within 30 days of expiry | reporting only, not yet enforced | WARN | 19 | exception RA-001, exception RA-002, exception RA-003, exception RA-004, exception RA-005, exception RA-006, exception RA-007, exception RA-008, exception RA-009, exception RA-010, exception RA-011, exception RA-012, exception RA-013, exception RA-014, exception RA-015, exception RA-016, exception RA-017, exception RA-018, exception RA-019 | none |
| G12 | EPSS available and at most 72 hours old | reporting only, not yet enforced | PASS | 0 | scores dated 2026-12-29 | none |
| G13 | ModSecurity (built from source) is the newest upstream 2.9.x release | enforced | PASS | 0 | installed 2.9.17, newest upstream 2.9.17 | none |
| G14 | Published SBOM and advisory report under 29 days old | enforced by the age check | PASS | 0 | image and SBOM are 0 days old at this check; the report is new | none |

Decision under the enforced checks: **PASS**. With the reporting-only checks counted as well it would be **REVIEW**.

## 5. Known exploitation and prioritization

### CISA Known Exploited Vulnerabilities

Catalog version 2026.12.29, released 2026-12-29T17:48:43Z, 1874 records, retrieved 2026-12-30T14:06:58Z. Matched by CVE id against all 237 unique CVEs of this image: **0** known-exploited CVEs.

### FIRST EPSS

Scores dated 2026-12-29 (retrieved 2026-12-30T14:06:58Z). 235 of 237 unique CVEs have a score; without a score: 2.

| Probability | Unique CVEs above it |
|---|---|
| greater than 1% | 15 |
| greater than 10% | 0 |
| greater than 50% | 0 |

Highest score: CVE-2019-9543 at 3.31%. The thresholds are strict and applied before rounding; the three counts overlap.

EPSS is an estimate of the probability that a CVE will see exploitation activity somewhere on the internet in the next 30 days. It is not the probability that a FairTPRM installation is breached, and a low score never overrides a required fix or a KEV match. We use it to order review.

### Review order

Known-exploited CVEs first, then CVEs rated Critical or High by NVD in packages the application starts or loads (and in any library), highest EPSS first.

| # | CVE | KEV | NVD | NVD score | Ubuntu priority | EPSS | Usage | Source package | Packages | Fix status | Next action |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | CVE-2019-9543 | no | High | 8.8 | Negligible | 3.31% | `direct` | poppler | 2 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-015) |
| 2 | CVE-2019-9545 | no | High | 8.8 | Negligible | 1.69% | `direct` | poppler | 2 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-015) |
| 3 | CVE-2026-92262 | no | Critical | 9.9 | Medium | 1.45% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-001) |
| 4 | CVE-2026-107815 | no | High | 8.5 | Medium | 1.38% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 5 | CVE-2026-97380 | no | High | 8.8 | Medium | 1.28% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 6 | CVE-2026-107821 | no | High | 8 | Medium | 1.20% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 7 | CVE-2026-85748 | no | Critical | 9.9 | Medium | 1.18% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-001) |
| 8 | CVE-2026-157918 | no | High | 8.7 | Medium | 1.14% | `loaded` | openjpeg2 | 1 | affected-no-fix | no distribution fix to install; applicability under investigation |
| 9 | CVE-2026-115557 | no | Critical | 9.4 | Medium | 1.03% | `direct` | python3.14 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-002) |
| 10 | CVE-2026-157917 | no | High | 8.8 | Medium | 1.03% | `loaded` | openjpeg2 | 1 | affected-no-fix | no distribution fix to install; applicability under investigation |
| 11 | CVE-2026-147812 | no | High | 8.7 | Medium | 1.00% | `loaded` | openjpeg2 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-013) |
| 12 | CVE-2026-85746 | no | Critical | 9.9 | Medium | 0.97% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-001) |
| 13 | CVE-2026-86047 | no | High | 7.7 | Medium | 0.86% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 14 | CVE-2026-136911 | no | High | 8.2 | Medium | 0.83% | `loaded` | boost1.90 | 2 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-004) |
| 15 | CVE-2021-25632 | no | High | 8.8 | Medium | 0.79% | `direct` | libreoffice | 15 | affected-no-fix | no distribution fix to install; applicability under investigation |
| 16 | CVE-2026-107823 | no | High | 7.2 | Medium | 0.79% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 17 | CVE-2026-144663 | no | High | 7.7 | Medium | 0.78% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 18 | CVE-2026-102523 | no | High | 8 | Medium | 0.75% | `direct` | mariadb | 5 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-012) |
| 19 | CVE-2026-11940 | no | High | 7.8 | Medium | 0.75% | `direct` | python3.14 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-016) |
| 20 | CVE-2026-7210 | no | High | 7.5 | Medium | 0.70% | `direct` | python3.14 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-016) |
| 21 | CVE-2026-19445 | no | Critical | 9.2 | Medium | 0.68% | `direct` | python3.14 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-002) |
| 22 | CVE-2026-120664 | no | High | 7.5 | Medium | 0.64% | `direct` | openssl | 2 | affected-no-fix | no distribution fix to install; applicability under investigation |
| 23 | CVE-2026-144715 | no | High | 8 | Medium | 0.58% | `loaded` | krb5 | 4 | affected-no-fix | no distribution fix to install; applicability under investigation |
| 24 | CVE-2026-19553 | no | High | 7.6 | Medium | 0.57% | `direct` | python3.14 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-016) |
| 25 | CVE-2026-154740 | no | High | 8.5 | Medium | 0.55% | `loaded` | sqlite3 | 1 | affected-no-fix | no distribution fix to install; risk accepted until 2027-01-20 (RA-018) |

Showing 25 of 48 CVEs in the review order. The full list is the `prioritized` array in [advisories.json](advisories.json).

## 6. Component evidence

### Operating system packages

1117 advisory matches in 109 of the 341 Ubuntu packages. Version evidence: 341 of 341 packages (package database in the image).

By how the application reaches the package. Usage is evidence about the package, not about a single vulnerable function in it.

| Usage | Package matches | Unique CVEs | Critical (NVD) | High (NVD) | Critical + High matches (NVD) | Critical (Ubuntu) | High (Ubuntu) |
|---|---|---|---|---|---|---|---|
| Direct: started or called by the application | 727 | 123 | 5 | 29 | 170 | 0 | 0 |
| Loaded: loaded into a running service or linked by a program the application starts | 151 | 124 | 0 | 19 | 26 | 0 | 0 |
| **Direct or loaded, deduplicated by CVE** | 878 | 227 | 5 | 43 | 196 | 0 | 0 |
| Dependency: required by a used package, not seen loaded (data, configuration or helper) | 232 | 133 | 5 | 26 | 52 | 0 | 0 |
| Present: part of the base system; not called by the application code (the system itself may use it) | 7 | 6 | 0 | 1 | 2 | 0 | 0 |

Severity of all matches, per source:

| Source | Critical | High | Medium | Low | Negligible | Unknown |
|---|---|---|---|---|---|---|
| Ubuntu priority, unique CVEs | 0 | 0 | 224 | 10 | 3 | 0 |
| Ubuntu priority, package matches | 0 | 0 | 1092 | 20 | 5 | 0 |
| NVD, unique CVEs | 5 | 43 | 162 | 24 | 1 | 2 |
| NVD, package matches | 28 | 222 | 758 | 101 | 5 | 3 |

No NVD rating in the scanner database: CVE-2026-141999, CVE-2026-149235.

Fix status, as Ubuntu states it for this release:

| Status | Meaning | Package matches | Unique CVEs | Packages |
|---|---|---|---|---|
| `fix-available` | fix published by the distribution for this release, not yet installed | 0 | 0 | 0 |
| `affected-no-fix` | no fixed package published by the distribution yet | 1086 | 229 | 86 |
| `vendor-wont-fix` | the distribution has deferred or declined a fix for this release | 29 | 6 | 28 |
| `not-applicable-transitional` | not applicable: empty transitional package | 2 | 2 | 1 |
| `unknown` | fix status not stated by the source | 0 | 0 | 0 |

An open status with no fixed version does not prove that a package is unaffected, and it does not say whether Ubuntu has finished its own triage.

#### Transitional packages

These advisories name a fixed version of a package that, in this image, is an empty transitional package: it owns no program or library. They are not counted as fixable.

| Advisory | Package | Installed | Fixed in | Why it does not apply | Where the code is |
|---|---|---|---|---|---|
| CVE-2026-56391 | coreutils | 9.5-1ubuntu2+0.0.0~ubuntu25 | 9.7-3ubuntu2.1 | on Ubuntu 26.04 this name only depends on coreutils-from-uutils; the tools are in rust-coreutils and gnu-coreutils | gnu-coreutils 9.7-3ubuntu2.1 (a fixed version) |
| CVE-2025-5278 | coreutils | 9.5-1ubuntu2+0.0.0~ubuntu25 | 9.7-3ubuntu2.1 | on Ubuntu 26.04 this name only depends on coreutils-from-uutils; the tools are in rust-coreutils and gnu-coreutils | gnu-coreutils 9.7-3ubuntu2.1 (a fixed version) |

### Packages from universe

Where the 341 packages come from in the Ubuntu archive: 335 from `main`, 6 from `universe`. `main` gets security updates from the distribution for the life of the release. `universe` is maintained by the community: the distribution publishes security updates for it only to subscribers of its paid extended maintenance. The exception is a `universe` package built from a source package that also builds `main` packages: it is rebuilt and published with every update of that source.

| Package | Version | Source package | Security updates | Usage | Open advisories |
|---|---|---|---|---|---|
| fonts-crosextra-caladea | 20200211-2 | fonts-crosextra-caladea | community, or the paid subscription | `present` | 0 |
| fonts-crosextra-carlito | 20230309-2 | fonts-crosextra-carlito | community, or the paid subscription | `present` | 0 |
| libzip5 | 1.11.4-2 | libzip | community, or the paid subscription | `loaded` | 0 |
| php8.5-intl | 8.5.4-0ubuntu1.9 | php8.5 | with the distribution (source also builds `main` packages) | `direct` | 1 |
| php8.5-xsl | 8.5.4-0ubuntu1.9 | php8.5 | with the distribution (source also builds `main` packages) | `direct` | 1 |
| php8.5-zip | 8.5.4-0ubuntu1.9 | php8.5 | with the distribution (source also builds `main` packages) | `direct` | 1 |

### PHP libraries (Composer)

0 advisory matches in 9 libraries. Version evidence: 9 of 9 (vendor/composer/installed.json in the image). The libraries and their usage are listed in [README.md](README.md).

### Front-end libraries and fonts

0 advisory matches in 59 components. These files are copied into the webroot and no package manager knows them, so coverage is limited: 47 of 59 have an exact version, and 36 of 59 carry a package identifier that an advisory database can match. A result of zero matches here covers only those.

Without a version (11), not checked against any advisory database: UItoTop, dancing-script (font), device.js, flag-icons, jquery-resize (Ben Alman), jquery.cookie, line icons (SVG set), materialize parallax, rd-input-label, roboto (font), template theme (style.css, fonts.css, script.js).

With a version range only (1): alpha modules (aUtil, aCounter, aProgressCircle, aCountdown, SimpleFilter, ScrollHandler, MultiToggles).

### Support lifecycle

A support end date is printed only when it was read from the distribution's own release table; otherwise the cell says "not verified". A row is marked WARNING when fewer than 180 days remain.

| Component | Installed | Source | Security updates by | Support end | Evidence | Note |
|---|---|---|---|---|---|---|
| Operating system (Ubuntu 26.04) | base-files 14ubuntu6.3 | Ubuntu main | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | standard security maintenance; paid extended maintenance runs to 2036-04-23 |
| PHP runtime and extensions | libapache2-mod-php8.5 8.5.4-0ubuntu1.9 | Ubuntu main (11) and Ubuntu universe (3) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | php8.5-intl, php8.5-xsl, php8.5-zip from universe, built from the same source as the main packages and updated with it |
| Apache HTTP Server | apache2-bin 2.4.66-2ubuntu2.10 | Ubuntu main (4) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| MariaDB | mariadb-server 1:11.8.6-5ubuntu0.1 | Ubuntu main (6) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| OpenSSL | libssl3t64 3.5.5-1ubuntu3.8 | Ubuntu main (2) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| LibreOffice | libreoffice-core 4:26.2.7.3-0ubuntu0.26.04.1 | Ubuntu main (14) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| Python and UNO bridge | python3.14-minimal 3.14.4-1ubuntu0.2 | Ubuntu main (6) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| ClamAV | clamav-daemon 1.5.5+dfsg-0ubuntu0.26.04.1 | Ubuntu main (4) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| Poppler PDF utilities | poppler-utils 26.01.0-2ubuntu0.3 | Ubuntu main (2) | Canonical (Ubuntu Security Team) | 2031-05-29 (1611 days left) | archive component in components.json; date from distro-info-data 2026.10.12-0ubuntu0.26.04.1, ubuntu.csv (ok) | - |
| ModSecurity (WAF module) | 2.9.17 | upstream release, built from source in the image build | OWASP ModSecurity project | not verified | not verified | newest upstream 2.9.x release at the check: 2.9.17 |
| PHP libraries (Composer, 9) | dompdf/dompdf v3.1.6, dompdf/php-font-lib 1.0.2, dompdf/php-svg-lib 1.0.2, masterminds/html5 2.10.0, onelogin/php-saml 4.3.2, phpmailer/phpmailer v7.5.3, robrichards/xmlseclibs 3.1.5, sabberworm/php-css-parser v9.3.0, thecodingmachine/safe v3.4.0 | Composer (Packagist) | each upstream project | not verified | not verified | covered by release check G02: no Critical or High advisory may ship |

## 7. Exceptions and remediation

Exceptions: 16 in use, 3 unused, 19 expiring within 30 days, 0 expired.

| Id | Advisory | Component | Version | Check | Reason | Expires | State |
|---|---|---|---|---|---|---|---|
| RA-001 | CVE-2026-85746, CVE-2026-85748, CVE-2026-92262 | mariadb | any | G08 | No fixed package is published by the distribution, which rates the issue Medium. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-002 | CVE-2026-115557, CVE-2026-19445 | python3.14 | any | G08 | No fixed package is published by the distribution, which rates the issue Medium. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-003 | CVE-2026-54369, CVE-2026-54370 | acl | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-004 | CVE-2026-136911 | boost1.90 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-005 | CVE-2026-154165 | expat | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | unused |
| RA-006 | CVE-2026-146837, CVE-2026-146838 | glibc | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | unused |
| RA-007 | CVE-2026-137326 | icu | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-008 | CVE-2026-144713, CVE-2026-144714 | krb5 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | unused |
| RA-009 | CVE-2026-100101, CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-104007, CVE-2026-104692, CVE-2026-104920, CVE-2026-108169, CVE-2026-63277, CVE-2026-84443 | libreoffice | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-010 | CVE-2026-11979 | libxml2 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-011 | CVE-2025-7425 | libxslt | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-012 | CVE-2026-101679, CVE-2026-101770, CVE-2026-101775, CVE-2026-101796, CVE-2026-101797, CVE-2026-102523, CVE-2026-107814, CVE-2026-107815, CVE-2026-107818, CVE-2026-107821, CVE-2026-107823, CVE-2026-144663, CVE-2026-86047, CVE-2026-97380 | mariadb | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-013 | CVE-2026-147812 | openjpeg2 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-014 | CVE-2026-17545 | php8.5 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-015 | CVE-2019-9543, CVE-2019-9545, CVE-2026-131844 | poppler | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-016 | CVE-2026-119170, CVE-2026-11940, CVE-2026-11972, CVE-2026-19553, CVE-2026-7210, CVE-2026-82049 | python3.14 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-017 | CVE-2025-71436 | raptor2 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-018 | CVE-2026-154739, CVE-2026-154740 | sqlite3 | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |
| RA-019 | CVE-2026-78410 | util-linux | any | G08 | No fixed package is published by the distribution. The likelihood of exploitation and the risk to this application are judged low. The risk is accepted for 30 days and reviewed again then; a fixed package is installed as soon as one is published. | 2027-01-20 | in use |

Remediation: a fixed package from Ubuntu is installed by rebuilding the image, which happens at every release and at the latest every 28 days. For the advisories that have no fixed package there is nothing to install; they stay listed, and the review order in section 5 says which are looked at first.

## 8. Changes since the last assessment

Compared with snapshot `20261228T163707Z-8305678aa5ae` (assessed 2026-12-28T16:37:07Z). Basis: **image changed (same tag, new digest)**.

| Change | Package matches | Unique CVEs |
|---|---|---|
| New | 40 | 21 |
| Fixed or removed | 18 | 2 |
| Unchanged | 1077 | - |

The image changed. New and removed rows mix software changes with advisory changes; the earlier image was not rescanned with today's data.

Earlier snapshots are listed in [HISTORY.md](HISTORY.md).

## 9. Evidence and verification

Check that the image you run is the image assessed here:

```
docker image inspect --format '{{.Id}} {{json .RepoDigests}}' dockerregistry.fairtprm.com/fairtprm:v3.1.0
```

The output must contain `sha256:b43b0031bd21ed3577f70b9c8787f78666da6043ea53cae550794e5fe6256048`. If it does not, this report describes a different build.

| File | Content |
|---|---|
| [advisories.json](advisories.json) | this assessment as data: every match, every count, the check results (snapshot `f63103d3d3ac675e3b8e`) |
| [manifest.json](manifest.json) | provenance, feed timestamps and checksums, SHA-256 of every file here |
| [fairtprm-v3.1.0.cdx.json](fairtprm-v3.1.0.cdx.json), [fairtprm-v3.1.0.spdx.json](fairtprm-v3.1.0.spdx.json) | the inventory (SBOM) in CycloneDX and SPDX |
| [reachability.json](reachability.json), [components.json](components.json) | usage class and evidence per component; archive component per OS package |
| [vex.json](vex.json) | OpenVEX statements for this image: 2 not_affected, 48 under_investigation |
| [SECURITY-POLICY.md](SECURITY-POLICY.md) | the release rules, thresholds and definitions |
| [HISTORY.md](HISTORY.md) | earlier snapshots |
| [README.md](README.md) | how the inventory and the usage classes are made |

| Source | State | Own date or version | Records | SHA-256 |
|---|---|---|---|---|
| Advisory database | retrieved 2026-12-30T14:42:43Z | 2026-12-30T06:20:26Z | - | - |
| CISA KEV | retrieved 2026-12-30T14:06:58Z | 2026.12.29 | 1874 | `170adaf75666c6544ed07d34c2332c1d440c660fd5c02048f319a155f35821bc` |
| FIRST EPSS | retrieved 2026-12-30T14:06:58Z | 2026-12-29 | 235 | `e724eff4873b15fd34c15e325424966ba517ea5b3c3bbaf5e2558d8cf5c26b47` |
| Ubuntu release dates | retrieved 2026-12-28T00:42:16Z | 2026.10.12-0ubuntu0.26.04.1 | 46 | `4d885d8ebe21b26874eb20b54e484f4a0842f5537233952a151ba5300b560358` |

The published image and its CycloneDX file are signed with the release key; how to check: [docs/signing](../signing/README.md). The other files here are not signed: the checksums in `manifest.json` detect an altered file, not a replaced set of files. Not done: no build attestation is published.

Statements in `vex.json` are limited to what the evidence supports: an advisory is never marked not affected because of its usage class, its EPSS score or a will-not-fix status.
