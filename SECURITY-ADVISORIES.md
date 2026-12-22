# Security Advisories

Every security advisory for the Fair TPRM & GRC Platform, newest first, in full. The same advisories are published
at [fairtprm.com/security-advisories.html](https://www.fairtprm.com/security-advisories.html). How to report a
vulnerability is in [SECURITY.md](SECURITY.md).

| ID | Published | Title | Affects | Severity |
|---|---|---|---|---|
| [FTPRM-2026-001](#ftprm-2026-001) | 2026-12-22 | CLM dashboard can show another user's contract summary | 3.1.0 (self-hosted) | Medium (CVSS 3.1: 4.3) |

---

## FTPRM-2026-001

**CLM dashboard can show another user's contract summary**

| | |
|---|---|
| Identifier | `FTPRM-2026-001` |
| Published | December 22, 2026, 01:52 UTC |
| Severity | Medium, CVSS 3.1 base score 4.3 (`CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N`) |
| Weakness | CWE-524 (use of a cache containing sensitive information), CWE-639 (authorization bypass through a user-controlled key) |
| Affected | v3.1.0 images published from December 21, 2026, 02:22 UTC until December 22, 2026, 01:52 UTC (about 23.5 hours). Versions 3.0.1 and 2.6.2 are not affected: their dashboard has no per-contract access lists. |
| Fixed in | The `v3.1.0` image with digest `sha256:98c586ef7bd1e8a884389651ea239bde14a160d143e985a4949b334567a7991a` |
| Exposure window | About 23.5 hours |
| Credit | [Idan Amos](https://www.linkedin.com/in/idan-amos-6555aa235/) ([LinkedIn](https://www.linkedin.com/in/idan-amos-6555aa235/)) |

### Impact

In Fair TPRM 3.1.0, the contract dashboard (Legal > Contracts > Dashboard) could show a signed-in user a portfolio summary that was calculated for a different user.

The dashboard reused a stored summary for users it judged to see the same contracts. Users who reach contracts only through per-contract access lists (no general contract viewing role) could share one stored entry even when their access lists differed. One such user could then see another user's vendor names and contract values: the value in force, the value by vendor, renewal decisions, contract types and the renewal timeline. A stored entry was reused for up to 15 minutes, and the problem could recur after that.

The contract list, contract pages and documents were not affected: they always applied the user's own access. The issue is read-only. It requires a signed-in user who can open the dashboard, the contract module switched on, and more than one user whose access comes from access lists.

### Patches

Fixed in the `v3.1.0` image with digest `sha256:98c586ef7bd1e8a884389651ea239bde14a160d143e985a4949b334567a7991a`, published December 22, 2026, 01:52 UTC. The dashboard summary is now calculated for every request under the signed-in user's access and is never stored. Summaries stored by earlier builds are removed when the database is upgraded. The page also refuses to show figures unless the request's contract-access context belongs to the signed-in user.

Update in the directory that holds your `docker-compose.yml`. `docker compose up -d` recreates the container when the image has changed; the data volumes are kept. No other action is needed.

```
docker compose pull
docker compose up -d
```

### Workarounds

Until you update, remove dashboard access from users who reach contracts only through access lists, or switch the contract module off.

### Affected versions

v3.1.0 images published from December 21, 2026, 02:22 UTC until December 22, 2026, 01:52 UTC (about 23.5 hours). Versions 3.0.1 and 2.6.2 are not affected: their dashboard has no per-contract access lists.

### Hosted instances

No hosted instance or trial ran an affected build. We checked every hosted container for the affected code on December 22, 2026.

### Credit

Reported privately by [Idan Amos](https://www.linkedin.com/in/idan-amos-6555aa235/) ([LinkedIn](https://www.linkedin.com/in/idan-amos-6555aa235/)) under our vulnerability disclosure policy. Thank you.

### References

- Website: https://www.fairtprm.com/security-advisory-ftprm-2026-001.html
- Changelog: [CHANGELOG.md](CHANGELOG.md), 3.1.0, Security
