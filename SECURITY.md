# Security Policy

Security is a top priority for the Fair TPRM & GRC Platform. This page says
which versions get security fixes, how to report a vulnerability, and what you
can expect from us afterwards.

## Supported versions

| Version | Status | Security fixes |
|---|---|---|
| 3.1.0 | Current release | Yes |
| 3.0.1 | Maintenance | Security fixes only |
| 2.6.2 | Maintenance | Security fixes only |
| 2.6.1 and earlier | End of life | No |

Fixes are published to the image tag of each supported version and to the
matching branch of this repository. Please confirm a finding against the newest
image of a supported version before you report it.

## Reporting a vulnerability

Email **tim.j.rice@hackrange.com**.

Please do not open a public issue, pull request or discussion for a suspected
vulnerability, and do not post details anywhere public until a fix is released.

A useful report contains:

- the version or image tag and, if you have it, the image digest;
- the affected page, endpoint or component;
- the account role you used (for example: no account, vendor contact,
  stakeholder, procurement, administrator);
- step-by-step instructions that reproduce the issue, with the exact requests
  or a short proof of concept;
- what an attacker gains: which data or function, and whose;
- any configuration that matters (SSO, WAF mode, integrations in use).

If the report contains sensitive data, say so in a first short message and we
will agree on a way to send the details.

## What to expect

| Step | Target |
|---|---|
| We acknowledge your report | within 3 business days |
| We tell you whether we could reproduce it, and how severe we rate it | within 10 business days |
| Fix for a Critical or High severity issue | within 30 days |
| Fix for a Medium or Low severity issue | in a regular release, normally within 90 days |

We keep you informed while we work on it, and we tell you when the fix is
released. We credit reporters by name under
[Cyber Security Disclosure Credits](#cyber-security-disclosure-credits) below,
unless they prefer not to be named. We
ask for coordinated disclosure: please give us up to 90 days from your report,
or until the fix is released if that is sooner, before you publish. If we need
longer we will say why and agree on a date with you.

## Rules for testing

Testing in good faith under these rules is welcome, and we will not take legal
action against you for it.

- Test only an installation that you own or operate, for example a container
  you started yourself from the published image. Do not test installations
  that belong to our customers or to anyone else, and do not test our hosted
  services without written permission.
- Do not access, change or delete data that is not yours. If you come across
  such data, stop, do not keep it, and tell us.
- No denial of service, no load or stress testing, no social engineering,
  no phishing, and no physical attacks.
- Do not use a finding for anything beyond showing that it exists.

## No bug bounty

This project does not run a bug bounty program and gives no financial reward
for reports. What we offer is recognition: a valid report is credited under
[Cyber Security Disclosure Credits](#cyber-security-disclosure-credits) below.
Please do not ask for payment, a reward or a "bounty" as a condition of sharing
details. A message that announces a vulnerability but holds back the details
until payment is agreed is not answered.

## Reports we do not act on

To keep time for real issues, the following are out of scope unless you show a
concrete, working attack against a supported version. Reports of this kind,
and unedited scanner output in general, may not receive a reply.

- Missing or "weak" HTTP security headers, cookie flags or TLS settings with no
  demonstrated exploit.
- SPF, DKIM, DMARC, DNSSEC, CAA or other DNS and email configuration of any
  domain.
- Version numbers, banners, software names or stack traces being visible.
- Clickjacking on pages that have no state-changing action, and self-XSS that
  needs the victim to paste code into their own browser.
- CSRF on logout, or on forms that change nothing.
- Missing rate limiting or account lockout with no demonstrated impact.
- User or email enumeration on login, registration or password reset pages.
- Open ports, directory listings of public files, robots.txt contents, or
  "information disclosure" of data that is public by design.
- Findings that need a rooted device, an outdated browser, physical access, or
  an administrator attacking their own installation.
- A dependency that has a published CVE, with no evidence that the vulnerable
  code can be reached in this product. Known open advisories for every
  component are already published in [docs/sbom/ADVISORIES.md](docs/sbom/ADVISORIES.md).
- Reports about third-party services, or about installations that someone else
  operates and has configured.
- Output of an automated scanner or an AI tool that was not checked by a
  person and reproduced against a real installation.

## Published advisories

We publish every vulnerability we fix in our own code, with what was affected,
for how long, and how to update. The full text of each advisory is in
[SECURITY-ADVISORIES.md](SECURITY-ADVISORIES.md), and the same advisories are at
[fairtprm.com/security-advisories.html](https://www.fairtprm.com/security-advisories.html).

| ID | Published | Title | Affects | Severity |
|---|---|---|---|---|
| [FTPRM-2026-001](SECURITY-ADVISORIES.md#ftprm-2026-001) | 2026-12-22 | CLM dashboard can show another user's contract summary | 3.1.0 | Medium |

## Cyber Security Disclosure Credits

We thank the people listed here for reporting a vulnerability privately and
giving us time to fix it. A reporter is listed once the fix is released, with
the name or handle they choose, unless they ask not to be named.

| Reporter | Issue | Fixed in |
|---|---|---|
| [Idan Amos](https://www.linkedin.com/in/idan-amos-6555aa235/) ([LinkedIn](https://www.linkedin.com/in/idan-amos-6555aa235/)) | [FTPRM-2026-001](SECURITY-ADVISORIES.md#ftprm-2026-001): CLM dashboard can show another user's contract summary | 3.1.0 (2026-12-22) |

## Security evidence

The software bill of materials, the open advisories for every component and
the release rules are published with each release in [docs/sbom](docs/sbom):
[ADVISORIES.md](docs/sbom/ADVISORIES.md) and
[SECURITY-POLICY.md](docs/sbom/SECURITY-POLICY.md).

The published image and its bill of materials are signed. The public key and how
to check them: [docs/signing](docs/signing/README.md).
