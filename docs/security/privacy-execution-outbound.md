# Privacy, execution and outbound HTTP — review increment

Static inspection of Atlas integration, gallery metadata and executable boundaries. No arbitrary code execution or SSRF demonstrated.

- Atlas server-side fetch uses a fixed HTTPS endpoint, peer/name verification, no redirects and a bounded response. No configurable remote fetch target was found in the reviewed integration.
- Entity navigation now rejects ambiguous paths, query strings and fragments. This does not change the fixed server-side endpoint.
- Cache refresh refuses symlink/special-file locks and verifies opened lock identity before use. Cache lock reads and gallery metadata reads are bounded.
- PHP entry points and Joomla layout resolution are trust boundaries; keep the deployment filesystem and native layout configuration protected.

## Outstanding acceptance
- Verify real HTTPS fetch, cache refresh, ordinary Atlas links, composer route recovery and stale cache on staging.
- Check webserver denies executable uploads, directory listing and direct access to gallery metadata/lock files. The approved gallery design currently stores public media, including staged files; no claim of confidentiality is made.
- Private gallery media requires a separate compatible storage and authorization design; no migration/deletion is performed here.
- Check server PHP, GD/libwebp patching, filesystem permissions and production configuration independently.
