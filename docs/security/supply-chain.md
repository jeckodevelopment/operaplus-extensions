# Supply chain and package controls

External GitHub Actions are pinned to the exact commits resolved from the previously used major tags. CI rejects mutable action references; Dependabot proposes reviewed updates. Read-only checkout jobs disable credential persistence. The release checkout retains credentials for its explicit git fetch/ancestry verification. Joomla 6.2.1 full ZIP is checked using the SHA-256 digest published by GitHub for the official release asset (https://github.com/joomla/joomla-cms/releases/tag/6.2.1).

Extension ZIPs now use deterministic metadata, reject symbolic links and unsafe package paths, verify archive CRC and duplicate names, and are built twice with digest comparison in quality CI. Existing stable release assets and update feeds are not changed. The new build format applies only to future approved releases.

Residual risks: runner images, mysql:8.0 and tool installers still depend on upstream distribution; exact Playwright version is retained but its transitives are not independently locked here. Native PHP/GD and host patch management, branch/ruleset protection, release authority and public release verification remain deployment/administrative checks. No new release or production deployment.
