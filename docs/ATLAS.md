# Atlas integration

Install lib_operaplus first, then the field plugin and the module. Enable the field plugin; create an article custom field of type Opera+ Atlas with name atlas-entities. Disable automatic display of the field in content. Select entities using the multiple-choice search control. Only type:id references are stored. Manual mode accepts type:id references separated by spaces or newlines. In contextual mode the module resolves the current published article and authorized field, and returns no markup when no valid entity exists (default). The template must also suppress empty module chrome and collapse empty sidebars; this is a separate template acceptance test. For explicit primary selection, create a second optional field named atlas-primary of the same type, with multiple selection disabled. Only a primary reference also present in atlas-entities is honored. Otherwise the first valid association is used. Composer links use the canonical URL supplied by the Atlas integration index (no Joomla-generated slugs); a missing or invalid URL suppresses the CTA.

## Unified editorial control (2.3.0)

In the Joomla administrator article editor, configure the existing conventional pair `atlas-entities` (multiple) and `atlas-primary` (single, optional) in the same field group. No replacement fields, database migration or changes to the module are needed. When both editable native controls are present, the existing searchable selector remains available, and the selected references appear in a list with a star and remove action. The redundant primary control is visually hidden, not disabled. Both original named inputs still submit to Joomla and retain native options validation and permissions. Clearing the star restores automatic primary selection; removing the chosen association clears its primary value. Existing unassociated primary values are not silently rewritten during initialization. References retained during an outage remain visible; only options accepted by the native primary selector can be chosen as primary.

If the controls are unavailable, disabled, conditional, in separate groups, or have an incompatible configuration, or the enhancement script is absent, use the native controls as before. The enhancement is limited to the administrator article form; the public module and its single/multiple-card behavior are unchanged. The frontend module continues to enforce membership of a primary in the selected associations.

Acceptance to complete on a real Joomla 6 installation: create/edit/save/reload; change and clear primary; remove the selected primary; missing catalogue entries; both native controls without JavaScript enhancement; editor ACL, category changes, keyboard operation and small-screen Atum layout. On 2 December 2026 the site operator reported the unified editor collaudo successful. On 2 December 2026 the site operator also approved the final frontend preview (PR #43): composer CTA, non-clickable images, and absence of duplicate module credits. Stable 2.3.0 release explicitly authorized.

Fixed HTTPS endpoint `https://opera.plus/atlas/entities-local.json`, 5-second HTTP timeout, maximum 4 MiB, redirects disabled, validated last-known-good cache under Joomla cache directory. Concurrent refresh requests use a nonblocking lock; failed refreshes have a five-minute retry cooldown. If the module resolves an associated composer whose cached URL is absent, it refreshes the index even within the normal one-hour TTL, preserving the last known good on failure. A successful response still lacking that URL also observes the five-minute cooldown. If PHP URL streams are unavailable, cached content is retained. Images with invalid attribution or links are omitted. Only exact same-origin content-addressed paths under /atlas/assets/images/media/ are permitted, including when decoding legacy cached indexes. The user confirmed successful installation of the 1.0.0 candidate on 25 November 2026; module visual acceptance and the Verdi portrait were confirmed on the preceding previews.

CI produces preview ZIPs for all fourteen extensions and a cumulative package. Native installation, reinstallation, removal, web upload and TinyMCE tests are automated. The Atlas field runtime test uses a deterministic local index and checks multiple/single selection, actual Joomla article save/reload and retention of references removed from the index. The first stable release includes a public feed verification gate.

## Image credits
The module displays plain, non-clickable images without credit disclosures or credit links. Attribution remains on Atlas; the index still validates author, source, license and credit metadata. The sole navigational CTA is the validated entity URL.

The release-candidate CI exercises the actual guest frontend after upgrading the 0.3.3 installation, including associated primary, all entities, unassociated primary, field/article access, unpublished and scheduled articles, unrelated pages, manual mode and empty states. Template chrome and sidebar collapse remain template requirements.

## ATLAS-LOCAL — production acceptance (2.2.2)

On 29 November 2026 the site operator reported all eight production checks passed:

| Check | Result |
| --- | --- |
| Manual Atlas module | PASS |
| Contextual Atlas module | PASS |
| Work images | PASS |
| Composer portraits | PASS |
| Local-only image loading | PASS |
| Correct and concise image attribution | PASS |
| Existing editorial Atlas associations preserved | PASS |
| No visual regressions | PASS |

**8/8 passed; ATLAS-LOCAL accepted.** Atlas deployment [46281244356](https://github.com/jeckodevelopment/opera-atlas/actions/runs/46281244356), integration PR #38 and stable release PR #39. Release workflow [46282433676](https://github.com/jeckodevelopment/operaplus-extensions/actions/runs/46282433676) passed both lifecycle matrices, web upload, code quality and public package/feed verification. The stable release remains immutable; this is a documentation-only record of the operator's manual acceptance. No further production checks are pending for this specific acceptance scope.

### Entity-specific images in the Magazine

The module prefers the exact locally published Atlas work cover for opera links, with the verified composer portrait as fallback. Editorial covers carry `usage_scope: opera_plus` and are rendered only on that hostname. Theatre links use exact verified local venue photography when available; other entities retain their existing behavior. Covers use a 3:4 display area, venue photographs 4:3, both contained without cropping or blending. Existing associations, links, cache and Atlas credit pages remain unchanged.

Production links inherit the artwork of their single canonical opera via `work_ids` in the same validated index, including its scope and fallback. The production's own link, title and ID stay unchanged. Multi-work or unresolved programmes do not select an arbitrary cover. No duplicate images or additional requests are introduced.


## Upcoming performances module

Install the cumulative preview package, then create a site module of type **Opera+ Atlas – Prossimamente in scena**. Assign its position and menu items. The module renders its own section heading (customizable) rather than Joomla module chrome. Defaults: grid, four columns, four productions, 30 calendar days including today. For sidebar use the vertical list and choose a limit. Optional exact Atlas region and municipality filters are applied before deduplication. No editorial fields or manual dates are required. The link text is configurable and the link points to the canonical In scena page.

Uses the same validated local index and one-hour shared cache as the existing module, with the existing retry cooldown. Older indexes without schedule arrays produce an empty state; no extra remote request is introduced. Grouped productions appear once with their next qualifying recital; composite programmes remain a single production. Exact canonical opera covers are rendered without a request-host restriction, including Opera+ test installations on other domains. The existing usage scope and source validation remain intact; this technical change does not extend third-party artwork reuse rights to unrelated sites. No composer portrait or arbitrary component cover is substituted. Missing artwork uses a neutral text placeholder. Module and assets are scoped; no template override or existing Atlas context module change.

Manual acceptance pending: real Joomla installation, grid and list in Magazine and institutional positions, configuration and navigation, narrow layouts, date rollover, missing covers and empty catalogue. The preview retains the current development manifest version; stable release is a separate approved step.

The horizontal grid has a dedicated compact presentation: 24px top separation, covers capped at 150 × 200 CSS pixels (fully contained, no cropping), section heading capped at 27.2px and opera titles at 19.2px at the default root font size. The sidebar list, data and module settings remain unchanged. Browser tests enforce the compact bounds.

The visual refinement uses individual rounded cards (0.7rem radius), neutral theme-aware surfaces, a transparent module background, consistent gaps and a simple text CTA. The horizontal artwork is capped at 138 × 184 CSS pixels; the sidebar retains compact thumbnails. Data, filters and configuration remain unchanged.

### 2.5.0 visual acceptance

The site operator approved the rounded-card presentation (PR #85) and authorized stable publication on 17 December 2026. The prior preview was tested on a Joomla site; production installation is not performed by the release workflow.
