# Advisory check

Image `fairtprm:v3.0.1` (`sha256:5f554901f67c`), checked 2026-12-27T17:28:28Z against an advisory database built 2026-12-27T06:18:46Z.

**Result: PASS.**

## Policy

1. No advisory of any severity with a fixed version available, in any component.
2. No Critical or High advisory in a PHP or front-end library, fixed or not.
3. A named advisory can be excepted for a limited time with a written reason. An expired exception fails the check.
4. The advisory database must be at most 3 days old.
5. The ModSecurity module, built from source, must be the newest upstream 2.9.x release.

The check runs before every release and whenever the test suite runs, because a component that was clean yesterday can have an advisory today.

## PHP and front-end libraries

No known advisories.

## Operating system packages

1799 advisories match the 346 Debian packages in the image. 0 have a fixed package available: the image carries every security update Debian has published for them.
The rest are open in Debian itself (`not-fixed`) or judged by Debian not to need a fix in this release (`wont-fix`). A release cannot remove those, so they are listed by how the application reaches the package.

| Reachability of the package | Critical | High | Medium | Low | Negligible | Unknown |
|---|---|---|---|---|---|---|
| `direct` (started or called by the application) | 0 | 207 | 483 | 38 | 84 | 0 |
| `loaded` (loaded into a running service or linked by a program the application starts) | 23 | 131 | 181 | 19 | 104 | 1 |
| `dependency` (required by a used package, not seen loaded (data, configuration or helper)) | 11 | 61 | 228 | 56 | 106 | 3 |
| `present` (installed, not reached by the application) | 9 | 23 | 13 | 1 | 17 | 0 |

### Critical and High, in packages the application runs or loads

| Package | Version | Reachability | Count | Advisories |
|---|---|---|---|---|
| libcurl3-gnutls | 7.88.1-10+deb12u15 | `loaded` | 29 | CVE-2026-10536, CVE-2026-107928, CVE-2026-111951, CVE-2026-11856, ... |
| libcurl4 | 7.88.1-10+deb12u15 | `loaded` | 29 | CVE-2026-10536, CVE-2026-107928, CVE-2026-111951, CVE-2026-11856, ... |
| libgssapi-krb5-2 | 1.20.1-2+deb12u5 | `loaded` | 12 | CVE-2026-107778, CVE-2026-111423, CVE-2026-112314, CVE-2026-112320, ... |
| libk5crypto3 | 1.20.1-2+deb12u5 | `loaded` | 12 | CVE-2026-107778, CVE-2026-111423, CVE-2026-112314, CVE-2026-112320, ... |
| libkrb5-3 | 1.20.1-2+deb12u5 | `loaded` | 12 | CVE-2026-107778, CVE-2026-111423, CVE-2026-112314, CVE-2026-112320, ... |
| libkrb5support0 | 1.20.1-2+deb12u5 | `loaded` | 12 | CVE-2026-107778, CVE-2026-111423, CVE-2026-112314, CVE-2026-112320, ... |
| clamav | 1.4.6+dfsg-0+deb12u1 | `direct` | 10 | CVE-2026-76411, CVE-2026-76414, CVE-2026-76415, CVE-2026-76416, ... |
| clamav-base | 1.4.6+dfsg-0+deb12u1 | `direct` | 10 | CVE-2026-76411, CVE-2026-76414, CVE-2026-76415, CVE-2026-76416, ... |
| clamav-daemon | 1.4.6+dfsg-0+deb12u1 | `direct` | 10 | CVE-2026-76411, CVE-2026-76414, CVE-2026-76415, CVE-2026-76416, ... |
| clamav-freshclam | 1.4.6+dfsg-0+deb12u1 | `direct` | 10 | CVE-2026-76411, CVE-2026-76414, CVE-2026-76415, CVE-2026-76416, ... |
| libclamav12 | 1.4.6+dfsg-0+deb12u1 | `direct` | 10 | CVE-2026-76411, CVE-2026-76414, CVE-2026-76415, CVE-2026-76416, ... |
| libreoffice-base-core | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libreoffice-common | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libreoffice-core | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libreoffice-style-colibre | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libreoffice-writer | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libuno-cppu3 | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libuno-cppuhelpergcc3-3 | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libuno-purpenvhelpergcc3-3 | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libuno-sal3 | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libuno-salhelpergcc3-3 | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| python3-uno | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| uno-libs-private | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| ure | 4:7.4.7-1+deb12u14 | `direct` | 10 | CVE-2026-101352, CVE-2026-101892, CVE-2026-101930, CVE-2026-101931, ... |
| libsqlite3-0 | 3.40.1-2+deb12u2 | `loaded` | 8 | CVE-2025-7458, CVE-2026-11824, CVE-2026-119373, CVE-2026-119379, ... |
| libc-bin | 2.36-9+deb12u15 | `loaded` | 7 | CVE-2026-146837, CVE-2026-146838, CVE-2026-19499, CVE-2026-5435, ... |
| libc6 | 2.36-9+deb12u15 | `loaded` | 7 | CVE-2026-146837, CVE-2026-146838, CVE-2026-19499, CVE-2026-5435, ... |
| libxml2 | 2.9.14+dfsg-1.3~deb12u6 | `loaded` | 7 | CVE-2026-6653, CVE-2026-74860, CVE-2026-86138, CVE-2026-86140, ... |
| sudo | 1.9.13p3-1+deb12u4 | `direct` | 5 | CVE-2026-149763, CVE-2026-150135, CVE-2026-155025, CVE-2026-155918, ... |
| libssl3 | 3.0.22-1~deb12u2 | `loaded` | 4 | CVE-2026-107493, CVE-2026-107496, CVE-2026-120664, CVE-2026-84786 |
| openssl | 3.0.22-1~deb12u2 | `direct` | 4 | CVE-2026-107493, CVE-2026-107496, CVE-2026-120664, CVE-2026-84786 |
| mariadb-client | 1:10.11.19-0+deb12u1 | `direct` | 3 | CVE-2026-101679, CVE-2026-101775, CVE-2026-101796 |
| mariadb-client-core | 1:10.11.19-0+deb12u1 | `direct` | 3 | CVE-2026-101679, CVE-2026-101775, CVE-2026-101796 |
| mariadb-common | 1:10.11.19-0+deb12u1 | `direct` | 3 | CVE-2026-101679, CVE-2026-101775, CVE-2026-101796 |
| mariadb-server | 1:10.11.19-0+deb12u1 | `direct` | 3 | CVE-2026-101679, CVE-2026-101775, CVE-2026-101796 |
| mariadb-server-core | 1:10.11.19-0+deb12u1 | `direct` | 3 | CVE-2026-101679, CVE-2026-101775, CVE-2026-101796 |
| libaom3 | 3.6.0-1+deb12u3 | `loaded` | 2 | CVE-2023-39616, CVE-2023-6879 |
| libgcc-s1 | 12.2.0-14+deb12u1 | `loaded` | 2 | CVE-2026-102010, CVE-2026-95619 |
| libgomp1 | 12.2.0-14+deb12u1 | `loaded` | 2 | CVE-2026-102010, CVE-2026-95619 |
| libstdc++6 | 12.2.0-14+deb12u1 | `loaded` | 2 | CVE-2026-102010, CVE-2026-95619 |
| python3.11-minimal | 3.11.2-6+deb12u9 | `direct` | 2 | CVE-2026-11972, CVE-2026-7210 |
| libicu72 | 72.1-3+deb12u1 | `loaded` | 1 | CVE-2026-137326 |
| libldap-2.5-0 | 2.5.13+dfsg-5 | `loaded` | 1 | CVE-2023-2953 |
| libncurses6 | 6.4-4 | `loaded` | 1 | CVE-2025-69720 |
| libtasn1-6 | 4.19.0-2+deb12u1 | `loaded` | 1 | CVE-2025-13151 |
| libtiff6 | 4.5.0-6+deb12u5 | `loaded` | 1 | CVE-2023-52355 |
| libtinfo6 | 6.4-4 | `loaded` | 1 | CVE-2025-69720 |
| libx11-6 | 2:1.8.4-2+deb12u2 | `loaded` | 1 | CVE-2026-88806 |
| poppler-utils | 22.12.0-2+deb12u3 | `direct` | 1 | CVE-2026-107705 |

The full list, one row per advisory, is in `advisories.json`.
