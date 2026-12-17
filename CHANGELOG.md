# Changelog

## [2.5.0] — 2026-12-17 (Upcoming Atlas performances)

- New Joomla module Opera+ Atlas – Prossimamente in scena: automatic upcoming productions, date and geographic filters, configurable grid and sidebar list, canonical production links, shared validated index/cache and exact opera artwork.
- Compact rounded cards, neutral theme-aware surfaces and transparent outer background. Composite programmes remain single entries and missing covers use a neutral placeholder.
- Site operator confirmed visual acceptance of PR #85 and authorized stable publication on 17 December 2026. Includes PRs #82–85 and the deployed Atlas schedule integration #1078.

## [2.4.7] — 2026-12-17 (Atlas entity labels)

- Display the linked entity type above Atlas card titles: Opera, Compositore, Produzione, Teatro or Festival (localized). Existing styling, images, titles, links and editorial associations remain unchanged.

## [2.4.6] — 2026-12-17 (Atlas production artwork)

- Production cards inherit the exact associated opera cover and its fallback from the validated Atlas index. Existing production links, artwork scope and layout are unchanged; multi-work or unresolved programmes do not inherit an arbitrary cover.

## [2.4.5] — 2026-12-17 (Atlas entity imagery)

- Prefer the exact Opera+ Atlas work cover for opera links, with verified composer portrait fallback; use verified local theatre photographs when available.
- Preserve existing article associations and CTA; use 3:4 cover and 4:3 venue display areas without cropping. Editorial work covers remain limited to opera.plus.

## [2.4.4] — 2026-12-13 (Opera+ TV setup runtime fix)

- Add a Joomla lifecycle case with a configured Opera+ TV category and assert the native YouTube field-category association; add bounded diagnostics for PHP errors without logging raw exception messages or server paths.

## [2.4.3] — 2026-12-13 (Opera+ TV category association fix)

- Repair existing Opera+ TV YouTube fields left by a partial setup, synchronize their configured category associations, verify the saved associations and log the underlying setup exception for administrators.

## [2.4.2] — 2026-12-13 (Opera+ TV)

- Aggiunto il plugin contenuti Opera+ TV e il campo URL YouTube nativo, con player privacy-enhanced tramite segnaposto. Il campo è assegnato alle categorie configurate negli stili Opera+.

## 2.4.1 — 2026-12-11 (candidate, not published)

- Security review: harden gallery access, uploads and diagnostics; editorial field permissions, URL and rendering boundaries; Atlas cache and sitemap resource controls.
- CI supply-chain pinning, deterministic ZIPs, SHA-256 integrity verification, updated Actions and mandatory lifecycle gate support.
- Staging acceptance and explicit release approval remain pending; public gallery storage and hosting configuration are unchanged.

## 2.4.0 — 2026-12-05

- Editorial Box: native Joomla media picker, inline local raster images, alt text and optional captions; safe HTML and URL validation. Existing field IDs, ACL and values preserved. Responsive presentation in Template 2.4.0. User acceptance reported on 5 December 2026 (Extensions #45, Template #157).

## 2.3.0 — 2026-12-02

- Unify Atlas editorial selection while retaining both native custom fields; production editor acceptance reported on 2 December 2026.
- Use canonical composer URLs from Atlas; remove duplicate module credits and keep images non-clickable; attribution remains on Atlas. Frontend acceptance confirmed on 2 December 2026. Refresh legacy cached composer routes early, retaining safe retry and last-known-good behavior.

## 2.2.2 — 2026-11-29

- Use the localized Atlas integration index and reject remote image URLs, including legacy cached values. Preserve editorial associations and show concise image credits and adaptation notices.
- Stable release verification passed; production ATLAS-LOCAL acceptance reported by the operator on 29 November 2026 (8/8). See `docs/ATLAS.md`.

## 2.2.1 — 2026-11-28

- BOX-T01: select the actual editorial root category in the system configuration/feed plugin; save to create missing fields or deliberately synchronize scope without reinstalling. Automatic alias matching remains optional. Preserve existing custom-field IDs, permissions and values, report missing/ambiguous categories and setup errors.

## 2.2.0 — 2026-11-28

- Opera+ Editorial Box: repeatable native custom fields, editor picker, safe article rendering and responsive Magazine styling (coordinated template update). Runtime and manual acceptance completed with 2.2.1 (BOX-T01–T07, 53/53).

## 2.1.0 — development (unreleased)

- Integrate Opera+ Sitemap into the cumulative package and native update feed. Add installer lifecycle and standalone adoption checks; preserve plugin settings and enabled state.

## 2.0.1 — development (unreleased)
- Uniform 4:3 thumbnail frames, centered crop and centered gallery rows including incomplete final rows. Preserve existing files and full lightbox images. Record GAL-T03/T04 and both earlier feedback checks as passed.

## 2.0.0 — 2026-11-28
- Editorial acceptance: transparent thumbnail backgrounds in editor and public gallery, and effective per-photo upload limit shown in the dialog; consistent client/server enforcement.
- Ensure Opera+ plugin providers load installed classes even when Joomla's generated namespace map is temporarily stale following an update; regression fixture covers the upgraded runtime.
- Opera+ Gallery: WebP variants, per-article storage, editor button with multiple uploads, reorder, credits and captions. Responsive frontend grid and accessible lightbox; copy-on-write editing, explicit cancellation and acceptance tests. Persistent staging expiry, committed-only rendering, safe offline stage cleanup and editor acceptance checklist.

## 1.1.1 — 2026-11-27
- Show conversion success, size savings or precise reason for preserving the original after each native Media Manager file upload. A small auto-enabled system companion displays the native response messages only in Media Manager (including its modal); no public page assets. Diagnostic log with reason codes, no file names. Support ordinary accented editorial filenames. Preserve overwrite protection. Fixes diagnostic gap in issue #18; actual staging cause remains to verify.

## 1.1.0 — 2026-11-27
- Add opt-in Media Action – Opera+ Image Optimizer: new local JPEG/PNG uploads become smaller WebP images before Joomla saves them, quality 90, maximum long edge 1920, orientation and transparency. Existing media unchanged. Seven package children. No stable release until acceptance.

## 1.0.2 — 2026-11-26
- Add opt-in administrative System – Opera+ Editorial Heading plugin: per-menu background, subtitle and height; native page heading remains the switch and title. No frontend execution beyond the client guard. Six package children; existing settings preserved.

## 1.0.1 — 2026-11-25
- Declare the release date in the cumulative and all five individual Joomla manifests; validate it against the versioned RELEASE_DATE in package builds (BUG-003).

## 1.0.0 — 2026-11-25
- Validate the actual 0.3.3 to 1.0.0 native package upgrade and persisted configuration/associations.
- Declare the site client in the package update feed and test native Joomla discovery using the generated feed.
- Test contextual and manual Atlas rendering in the real Joomla guest frontend, access and publication restrictions, primary associations and empty states.
- Require all three CI suites for stable publication; check public update feed and downloadable package checksum after publishing. Approved module design unchanged.

## 0.3.3 — development preview
- Remove visible credit rows for public-domain and CC0 Atlas images; retain complete accessible attribution behind a compact disclosure for CC BY and CC BY-SA.
- Add browser regression checks for each license family, fallback images and entities without a destination page.

## 0.3.2 — development preview
- Preserve visible CTA and Atlas link labels in the Opera+ sidebar; compact responsive typography and accessible button sizing.
- Accept the verified Wikimedia thumbnail host used by the Atlas integration index without relaxing other image/license checks.
- Add regression fixtures for host CSS overrides and thumbnail origin validation.

## 0.3.1 — development preview
- Fix optional empty Atlas associations in article forms while retaining native options validation.
- Add native browser acceptance for package upload, editorial templates and Atlas field persistence.

## 0.3.0 — development preview
- Native cumulative package, centralized stable update feed generation, gated tagged-release workflow.
- Automated Joomla 6 installation, reinstall and removal tests for individual and cumulative packages.

## 0.2.0 — development preview
- Standalone responsive editorial Atlas and CTA cards; warm backgrounds, serif headings, right-side portrait, credits and full-width buttons.
- Explicit primary association, cache lock and failure backoff.
- Browser fixture checks and visual artifacts for editorial modules.
- Five individual ZIPs. Joomla install/upgrade and stable publication remain pending.

## 0.1.0 — development preview
- Initial shared Atlas client, association field and module, CTA and editor templates.
