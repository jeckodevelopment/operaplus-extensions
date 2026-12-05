# Opera+ Editorial Box — 1.0.0

Status: Editorial Box 1.0.0 accepted in production on 2026-11-28 with Extensions 2.2.1 and Template 2.2.0; BOX-T01–T07 passed (53/53).

## Scope

- Native article custom-field group “Box editoriali”, assigned to Magazine categories only; repeatable Joomla subform, native editor, four types (Approfondimento, Opinione, Nota della redazione, Contesto), title, body, optional signature, stable 128-bit random ID.
- Editor button inserts a standalone paragraph containing a reference to a selected row, including unsaved rows. No independent article save, no AJAX write and no new database tables. Reordering does not alter the reference.
- Content plugin renders only the current article's authorised fields; removes orphaned and duplicate placements. No list/card/OG output or frontend JS. Shared template CSS provides right float and single-column narrow layout.
- Native ACL, workflow and text filters must remain effective. Output uses semantic aside, escaped text and allowlisted editorial HTML. The image enhancement permits site-local raster images with optional captions inside the body, but not remote images, video, SVG, arbitrary CSS, scripts or other embeds.
- Install/upgrade must be idempotent; preserve category assignments and existing values. Native field setup, editor bridge, content plugin and package integration are implemented. Native web installer, unsaved row insertion, article save/reload and guest rendering passed in CI. Editorial polish adds an editor-only label, preview/index token cleanup and explicit article access gating; see the accompanying browser checks.

## Acceptance

BOX-T01 install/upgrade, opt-in plugins, no duplicate field definitions; category isolation.
BOX-T02 new unpublished article, insert multiple unsaved boxes, native save/reopen, formatting and signature.
BOX-T03 reorder, delete, duplicate and orphan references; cancel edits and verify persisted values.
BOX-T04 author and editorial manager, field ACL, workflow and revisions; no access outside article.
BOX-T05 desktop/tablet/mobile, float, narrow container, adjacent boxes/gallery and dark style, contrast and keyboard.
BOX-T06 category teasers, related cards, search, metadata and feed: no box payload or raw references.
BOX-T07 XSS and malicious URLs, no frontend JS, no assets on unrelated pages; regression existing editorial tools.

## Accettazione manuale — 28 novembre 2026

Esiti comunicati dal referente redazionale sul sito in produzione con Extensions 2.2.1 e Template 2.2.0. Tutti i sette lotti superati, 53/53 controlli positivi, nessuna anomalia residua segnalata. Il primo tentativo con 2.2.0 aveva evidenziato la dipendenza dall'alias e l'assenza del box in frontend: il ricollaudo 2.2.1 ha sostituito quell'esito.

| Lotto | Controlli | Esito |
| --- | ---: | --- |
| BOX-T01/T02 | 11/11 | Aggiornamento, selezione radice, conferma configurazione, sottocategorie, nessun duplicato, scheda, creazione, inserimento TinyMCE, salvataggio/riapertura, frontend, grafica |
| BOX-T03 | 7/7 | Tre box prima del salvataggio, inserimento multiplo, riordino, duplicati, orfani, rimozione riferimento, annullamento |
| BOX-T04 | 8/8 | Redattore, modifica, revisione, responsabile, pubblicazione, esclusione istituzionale, ripristino versione, protezione non pubblicati |
| BOX-T05 | 9/9 | Desktop, tablet, mobile, colori/tipografia, leggibilità, box consecutivi, immagini/gallerie, overflow, contrasto/link |
| BOX-T06 | 8/8 | Homepage, categorie, correlati, ricerca, description, OG, RSS/Atom, assenza marker pubblico |
| BOX-T07 | 10/10 | HTML consentito, sanitizzazione, URL, assenza JS, CSS selettivo, gallerie, modelli, WebP, Atlas, prestazioni |

Release di riferimento: [Extensions 2.2.1](https://github.com/jeckodevelopment/operaplus-extensions/releases/tag/v2.2.1), [Template 2.2.0](https://github.com/jeckodevelopment/tpl_operaplus/releases/tag/v2.2.0). [Pipeline di pubblicazione Extensions](https://github.com/jeckodevelopment/operaplus-extensions/actions/runs/46196673499) superata. I risultati manuali sono dichiarati dal referente, non misure indipendenti; nessun valore numerico di performance comunicato. Chiusura funzionale 1.0.0; eventuali evoluzioni restano fuori ambito.

## Inline images (Extensions 2.4.0 and Template 2.4.0)

User acceptance of the coordinated preview packages was reported on 5 December 2026. Use the native Media button in the box editor to upload/select local Joomla images, add alt text and optional captions. The managed field upgrade enables the media button on previously disabled box editors without recreating fields or altering stored values or ACL. Other installed editor buttons are hidden at provisioning. The renderer only accepts raster image URLs under the local images directory, removes unsafe attributes and respects native Joomla filters. The companion template constrains images to the box content width and preserves aspect ratio on narrow screens. No custom upload endpoint is introduced.

## Future scope

Pull quotes, cast/production fact sheets, reading recommendations and references, historical timelines. Do not implement these in 1.0.0.

## Setup

Install Extensions 2.2.1 and Template 2.2.0. Open System → Plugins → System - Opera+ Editorial Box Configuration and Feed (element `operaplus_editorialfeed`) as a Super User, ensure it is enabled, select the actual Magazine root category, and save. This creates missing fields and assigns the parent field to that category and its published/unpublished non-trashed descendants. Save again after adding categories or to retry setup. Explicit saves replace only the parent field's native category associations; field IDs, ACL, and values are preserved. Boxes belonging to articles outside the new scope become hidden, not deleted. No alias or duplicate category is required. Automatic mode attempts a unique active `magazine` alias for first setup and never changes existing assignments. Package upgrades use the configured category for missing definitions without replacing existing assignments. Missing/invalid categories leave existing fields unchanged and display a warning. Enable both author-facing plugins explicitly after verifying the fields and `core.edit.value` permission for the editorial groups. Uninstall intentionally retains definitions and values. Legacy dummy categories can be removed only after confirming they are empty and the new scope is correct. Production ACL and revision restoration passed BOX-T04.

## Editor instructions

Create a box in the Box editoriali tab, fill type/title/text, optionally signature, then return to Content and use CMS Content → Editorial box. The editor displays a styled placeholder with the current title; saved HTML contains only the portable reference. Remove its paragraph to remove the placement, or remove the native row to make the placement orphaned. The editor highlights missing references; public output suppresses them. No frontend script is installed. Native Joomla 6 versions use form snapshots; restore with actual site permissions and versioning enabled passed BOX-T04. Legacy versions and older custom-field snapshots are not guaranteed to restore box values.

Native category and featured RSS/Atom feeds bypass content preparation. A small system companion, enabled on first installation, strips reference markers only from `com_content` feed item descriptions and only when the Editorial Box content plugin is enabled. Keep it enabled for feed compatibility. It has no frontend assets, no frontend writes and no effect on normal page rendering. Its administrative configuration uses native plugin save with explicit Super User permission. The two author-facing plugins remain opt-in.
