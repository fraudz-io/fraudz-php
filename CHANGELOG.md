# Changelog

## 0.1.0 (2026-12-19)

First release.

- `Fraudz\Fraudz` client for the server API: `checkLead`, `checkIp`, `checkSession`, `trackEvent`,
  `reportOutcome`, `getVisitor`.
- Typed results with `isBlocked()`, `needsReview()` and `isAllowed()`; full JSON in `->raw`.
- Exceptions per status (401, 402, 404, 422, 429), connection errors, safe retries (network errors and
  502/503/504 only). Pluggable HTTP transport (curl by default).
- `Fraudz\Webhook::verify()` for `Fraudz-Signature` headers, with replay protection.
