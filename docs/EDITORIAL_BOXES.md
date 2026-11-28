# Opera+ Editorial Box — 1.0.0

Status: implementation on main with editorial polish under review; no release or manual acceptance yet.

## Scope

- Native article custom-field group “Box editoriali”, assigned to Magazine categories only; repeatable Joomla subform, native editor, four types (Approfondimento, Opinione, Nota della redazione, Contesto), title, body, optional signature, stable 128-bit random ID.
- Editor button inserts a standalone paragraph containing a reference to a selected row, including unsaved rows. No independent article save, no AJAX write and no new database tables. Reordering does not alter the reference.
- Content plugin renders only the current article's authorised fields; removes orphaned and duplicate placements. No list/card/OG output or frontend JS. Shared template CSS provides right float and single-column narrow layout.
- Native ACL, workflow and text filters must remain effective. Output uses semantic aside, escaped text and allowlisted editorial HTML. Formatting does not include embedded media, arbitrary CSS or scripts.
- Install/upgrade must be idempotent; preserve category assignments and existing values. Native field setup, editor bridge, content plugin and package integration are implemented. Native web installer, unsaved row insertion, article save/reload and guest rendering passed in CI. Editorial polish adds an editor-only label, preview/index token cleanup and explicit article access gating; see the accompanying browser checks.

## Acceptance

BOX-T01 install/upgrade, opt-in plugins, no duplicate field definitions; category isolation.
BOX-T02 new unpublished article, insert multiple unsaved boxes, native save/reopen, formatting and signature.
BOX-T03 reorder, delete, duplicate and orphan references; cancel edits and verify persisted values.
BOX-T04 author and editorial manager, field ACL, workflow and revisions; no access outside article.
BOX-T05 desktop/tablet/mobile, float, narrow container, adjacent boxes/gallery and dark style, contrast and keyboard.
BOX-T06 category teasers, related cards, search, metadata and feed: no box payload or raw references.
BOX-T07 XSS and malicious URLs, no frontend JS, no assets on unrelated pages; regression existing editorial tools.

## Future scope

Pull quotes, cast/production fact sheets, reading recommendations and references, historical timelines. Do not implement these in 1.0.0.

## Setup

Install the cumulative development package and matching template. On a site with a unique `magazine` category alias the installer creates native definitions for it and its existing descendants. If the category is absent or ambiguous the installer skips setup; resolve the category and rerun the installation. Enable both Editorial Box plugins explicitly after verifying native field definitions and `core.edit.value` permission for editorial groups. Add future Magazine categories to the field's native category selection. Existing definitions and values are preserved on upgrade; uninstall intentionally retains them. CI confirms native Joomla save/reload and field setup in disposable Joomla; production permissions and revision restoration remain manual acceptance items. Target cumulative package version 2.2.0, with matching template version 2.2.0. No stable release has been published.

## Editor instructions

Create a box in the Box editoriali tab, fill type/title/text, optionally signature, then return to Content and use CMS Content → Editorial box. The editor displays a styled placeholder with the current title; saved HTML contains only the portable reference. Remove its paragraph to remove the placement, or remove the native row to make the placement orphaned. The editor highlights missing references; public output suppresses them. No frontend script is installed. Native Joomla 6 versions use form snapshots; verify restore with actual site permissions and versioning enabled before relying on it. Legacy versions and older custom-field snapshots are not guaranteed to restore box values.

Native category and featured RSS/Atom feeds bypass content preparation. A small system companion, enabled on first installation, strips reference markers only from `com_content` feed item descriptions and only when the Editorial Box content plugin is enabled. Keep it enabled for feed compatibility. It has no frontend assets, no writes and no effect on normal page rendering. The two author-facing plugins remain opt-in.
