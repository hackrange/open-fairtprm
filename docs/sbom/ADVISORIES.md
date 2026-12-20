# Advisory check

Image `fairtprm:v3.1.0` (`sha256:429d87686753`), checked 2026-12-20T23:33:47Z against an advisory database built 2026-12-20T06:18:31Z.

**Result: PASS.**

## Policy

1. No advisory of any severity with a fixed version available, in any component.
2. No Critical or High advisory in a PHP or front-end library, fixed or not.
3. A named advisory can be excepted for a limited time with a written reason. An expired exception fails the check.
4. The advisory database must be at most 3 days old.
5. The ModSecurity module, built from source, must be the newest upstream 2.9.x release.
6. An advisory against an empty transitional package (a name with no program in it) is reported, not counted: the code is in another package, which is checked under its own name. The names are listed in the check itself.

The check runs before every release and whenever the test suite runs, because a component that was clean yesterday can have an advisory today.

## PHP and front-end libraries

No known advisories.

## Operating system packages

1190 advisories match the 341 Ubuntu packages in the image. 0 have a fixed package available: the image carries every security update Ubuntu has published for them.
The rest are open in Ubuntu itself (`not-fixed`) or judged by Ubuntu not to need a fix in this release (`wont-fix`). A release cannot remove those, so they are listed by how the application reaches the package.

| Reachability of the package | Critical | High | Medium | Low | Negligible | Unknown |
|---|---|---|---|---|---|---|
| `direct` (started or called by the application) | 0 | 0 | 798 | 0 | 2 | 0 |
| `loaded` (loaded into a running service or linked by a program the application starts) | 0 | 0 | 130 | 7 | 3 | 0 |
| `dependency` (required by a used package, not seen loaded (data, configuration or helper)) | 0 | 0 | 232 | 11 | 0 | 0 |
| `present` (installed, not reached by the application) | 0 | 0 | 5 | 2 | 0 | 0 |

### Critical and High, in packages the application runs or loads

| Package | Version | Reachability | Count | Advisories |
|---|---|---|---|---|

### Transitional packages

These advisories name a fixed version of a package that, in this image, is an empty transitional package: it owns no program or library. They are not counted as fixable.

| Advisory | Package | Installed | Fixed in | Why it does not apply |
|---|---|---|---|---|
| CVE-2026-56391 | coreutils | 9.5-1ubuntu2+0.0.0~ubuntu25 | 9.7-3ubuntu2.1 | on Ubuntu 26.04 this name only depends on coreutils-from-uutils; the tools are in rust-coreutils and gnu-coreutils |
| CVE-2025-5278 | coreutils | 9.5-1ubuntu2+0.0.0~ubuntu25 | 9.7-3ubuntu2.1 | on Ubuntu 26.04 this name only depends on coreutils-from-uutils; the tools are in rust-coreutils and gnu-coreutils |

## Archive components

Where each of the 341 packages comes from in the Ubuntu archive: 335 from `main`, 6 from `universe`.
`main` gets security updates from the distribution for the life of the release. `universe` is maintained by the community: the distribution publishes security updates for it only to subscribers of its paid extended maintenance. The exception is a `universe` package built from a source package that also builds `main` packages: it is rebuilt and published with every update of that source.

### Packages from universe

| Package | Version | Source package | Security updates | Reachability | Open advisories |
|---|---|---|---|---|---|
| fonts-crosextra-caladea | 20200211-2 | fonts-crosextra-caladea | community, or the paid subscription | `present` | 0 |
| fonts-crosextra-carlito | 20230309-2 | fonts-crosextra-carlito | community, or the paid subscription | `present` | 0 |
| libzip5 | 1.11.4-2 | libzip | community, or the paid subscription | `loaded` | 0 |
| php8.5-intl | 8.5.4-0ubuntu1.8 | php8.5 | with the distribution (source also builds `main` packages) | `direct` | 1 |
| php8.5-xsl | 8.5.4-0ubuntu1.8 | php8.5 | with the distribution (source also builds `main` packages) | `direct` | 1 |
| php8.5-zip | 8.5.4-0ubuntu1.8 | php8.5 | with the distribution (source also builds `main` packages) | `direct` | 1 |

The full list, one row per advisory, is in `advisories.json`.
