# Atlas integration

Install lib_operaplus first, then the field plugin and the module. Enable the field plugin; create an article custom field of type Opera+ Atlas with name atlas-entities. Disable automatic display of the field in content. Select entities using the multiple-choice search control. Only type:id references are stored. Manual mode accepts type:id references separated by spaces or newlines. In contextual mode the module resolves the current published article and authorized field, and returns no markup when no valid entity exists (default). The template must also suppress empty module chrome and collapse empty sidebars; this is a separate template acceptance test. For explicit primary selection, create a second optional field named atlas-primary of the same type, with multiple selection disabled. Only a primary reference also present in atlas-entities is honored. Otherwise the first valid association is used. Composer links are omitted when no route exists.

Fixed HTTPS endpoint `https://opera.plus/atlas/entities-local.json`, 5-second HTTP timeout, maximum 4 MiB, redirects disabled, validated last-known-good cache under Joomla cache directory. Concurrent refresh requests use a nonblocking lock; failed refreshes have a five-minute retry cooldown. If PHP URL streams are unavailable, cached content is retained. Images with invalid attribution or links are omitted. Only exact same-origin content-addressed paths under /atlas/assets/images/media/ are permitted, including when decoding legacy cached indexes. The user confirmed successful installation of the 1.0.0 candidate on 25 November 2026; module visual acceptance and the Verdi portrait were confirmed on the preceding previews.

CI produces preview ZIPs for all five extensions and a cumulative package. Native installation, reinstallation, removal, web upload and TinyMCE tests are automated. The Atlas field runtime test uses a deterministic local index and checks multiple/single selection, actual Joomla article save/reload and retention of references removed from the index. The first stable release includes a public feed verification gate.

## Image credits
For all displayed images, including Public Domain and CC0, a compact native disclosure labeled Image credits preserves the author/credit, original source and license links, even when an entity has no Atlas page. The same rule applies to fallback images. The index metadata and attribution on Atlas are unchanged.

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
