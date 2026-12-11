# Resource limits and HTTP review

Sitemap generation is guest-only, GET/HEAD-only, and fails closed on errors. It retains immediate visibility checks rather than a persistent TTL cache that could serve obsolete ACL or publication state. SQL filters guest-inaccessible articles; candidate collections are bounded; repeated category eligibility decisions are memoized per request. Oversized conditional request headers are ignored. XML responses keep nosniff and errors no-store.

Acceptance: verify normal XML, GET/HEAD, conditional requests, updated and unpublished articles, exclusions, guest access, and overflow behavior on staging. Measure large-catalog generation cost and configure host-level rate limits if needed. No persistent cache, automatic gallery deletion or production changes. Native server limits, PHP memory/time configuration, reverse proxy and actual response headers require separate verification.
