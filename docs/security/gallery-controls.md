# Gallery security controls — first review

Scope: gallery editor and content plugin, storage and image conversion. Static inspection is not a production penetration test.

| Control | Implementation | Verification |
|---|---|---|
| Admin-only gallery operations; article edit/ownership and media permissions | Present | Runtime positive and negative checks; role matrix outstanding |
| POST and Joomla CSRF token | Present | Runtime missing/invalid token and GET checks |
| Article-bound paths, random identifiers, symlink rejection | Present | Store tests |
| Editing stage eligibility and image count checked before conversion and again under lock | Hardened | Store regression |
| HTML article rendering requires access-view | Hardened | Positive runtime scenario; restricted article scenario pending |
| Public media confidentiality | Deployment/design limitation | See docs/GALLERY.md; no claim that direct URLs are private |

## Acceptance scenarios

- Verify an administrator/editor with the proper permissions can create, edit and display a gallery.
- Verify guest, insufficient media permissions, another author's article without edit rights, invalid CSRF and GET cannot perform editor operations.
- Verify published accessible articles render galleries; restricted, unpublished, list and feed contexts do not render gallery markup.
- Verify expired or committed stages cannot invoke image conversion; existing valid uploads and revisions remain intact.
- Check HTTP direct file access and directory listing on staging, separately from Joomla article ACL.
- Verify the full existing CI, package installation and gallery runtime checks.

No production tests or automatic deletion are part of this change. Record implementation and dynamic acceptance independently.

## Storage and retention decision (issue #57)

Retain standard public Joomla storage. No private media claim, migration, URL change, or automatic deletion. The operator can continue normal editorial workflows without another storage system. Confidential/embargoed assets must be kept outside the public webroot until cleared for publication. The editor warns before upload. Native CI checks the documented direct media access even before the article is published; the site-specific server policy and directory listing still require staging verification. An unpublished/restricted article is a separate access boundary. Inventory reports missing expected photo variants and unreferenced WebP files; the latter are not proof of orphaning. Stages with unexplained photos or missing variants are classified for manual review. Preserve all committed/legacy revisions, including inserted-but-unsaved copies, and take a backup before the existing explicit offline expired-stage purge. No scheduled deletion. No production tests or changes.
