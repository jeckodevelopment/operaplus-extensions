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
