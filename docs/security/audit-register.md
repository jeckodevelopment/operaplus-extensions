# Opera+ security review — 2026-12-11

Scope: operaplus-extensions and tpl_operaplus, with integration boundaries only for Joomla core, JD Learn and Atlas. The first static/hardening review is not a penetration test or a security certification. CI evidence is available on each linked PR; the final review PR remains subject to its own CI and merge.

| Area | Evidence (extensions / template) | Residual acceptance |
|---|---|---|
| SEC-ACL, SEC-CSRF, SEC-FILE | #47 / tpl #172; gallery store and runtime | Real role matrix; direct file URLs |
| SEC-XSS, SEC-SQL | #48 / tpl #173; renderer and URL fixtures | Native content filtering and runtime inputs |
| SEC-PRIV, SEC-RCE, SEC-SSRF | #49 / tpl #174; Atlas cache and SEO fixtures | Public gallery files; filesystem, outbound network |
| SEC-DOS, SEC-HTTP | #50 / tpl #175; sitemap bounds, native assets | Load tests, header and CSP policy |
| SEC-JOO, SEC-OVR | #51 / tpl #176; field ACL, native layouts | Actual integration and installed versions |
| SEC-DEP, SEC-CI, SEC-PKG | #52 / tpl #177; pins, SHA-256, package lifecycle | Branch protection, transitive tools, host updates |
| SEC-LOG, SEC-TEST | This change / corresponding template change | Confirm log permissions, retention, production error display and runtime tests |

## Findings and residual risks

No critical vulnerability demonstrated in reviewed paths. This is not a statement that no vulnerabilities exist. Public gallery images (including stages and retained revisions) are an explicit design limitation; do not use for confidential or embargoed material. Private gallery storage/migration requires separate design and acceptance. Verify metadata/lock exposure and webserver execution controls. Sitemap keeps fresh ACL rather than persistent caching; measure load and configure host rate limits. CSP enforcement, TLS, HSTS, response cache, referrer policy and actual hosting configuration remain unverified. Dependency pinning does not make upstream tooling fully hermetic.

## SEC-LOG / SEC-TEST

Known conversion and media-policy codes are explicitly allowlisted; unknown errors return a generic message, including unexpected article-lookup failures. Installer/editorial setup and sitemap logs use fixed diagnostic codes (OP-SETUP-01/02, OP-SITEMAP-01), not exception text. The sitemap retains its safe error response even if logging fails. Existing optimizer logging reports bounded reason codes and byte counts.

Test gate: run all applicable PR workflows, not only syntax checks. The review does not change release versions or publish packages to production. Keep manual acceptance separate: staging guest/editor/admin and cross-account tests, protected media HTTP behavior, malformed input fixtures, installer/upgrade/uninstall, load/headers, log storage outside web access, retention and permissions, and installed release inventory. Record actual results, not inferred passes. No production tests have been performed by this review.
