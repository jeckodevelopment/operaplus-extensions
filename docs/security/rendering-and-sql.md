# Rendering and SQL review

Static review, not a penetration test. Existing HTML escaping, editorial HTML reconstruction, DOM textContent and typed/quoted SQL conditions were inspected.

- Gallery lookup now explicitly binds the integer article ID.
- Gallery shortcode expansion excludes interactive and inert markup contexts.
- Editorial links validate parsed scheme/host and reject embedded credentials.
- CTA local image paths reject ambiguous encodings and traversal after decoding.
- Existing unit and Joomla lifecycle tests cover normal workflows; new tests cover negative URL and shortcode cases.

No SQL injection or executable XSS has been demonstrated. These changes are defense in depth. Joomla core filtering, real user roles, production CSP and external media behavior still require runtime acceptance.
