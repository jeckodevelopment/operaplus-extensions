# Required CI checks and branch protection

The lifecycle workflow exposes the stable job name `extensions-lifecycle-gate`. It always runs after the matrix and fails unless the aggregate matrix result is success, including failure, cancellation or skip. This avoids coupling branch rules to matrix versions or checksums. Existing matrix jobs remain unchanged.

Repository administrator acceptance (issue #56):

- Require PRs for main, and prevent force pushes and deletion. Review bypass permissions and avoid requiring unavailable reviewers in a single-maintainer repository.
- Select required checks from a successful PR run: `quality`, `extensions-lifecycle-gate`, and `web-upload`. The path-filtered sitemap workflow remains applicable where triggered; do not make an absent check an unconditional blocker.
- Require branches to be up to date if compatible with the repository workflow; verify release and Dependabot compatibility. Confirm an unsuccessful PR is blocked and a successful PR can merge.
- Ruleset settings are not applied by this code change. Record effective GitHub rule settings and validation evidence in the issue.
