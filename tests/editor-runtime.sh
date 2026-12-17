#!/usr/bin/env bash
set -euo pipefail
: "${JOOMLA_ROOT:?}"
root="$(pwd)"
version="$(cat VERSION)"
(cd "$JOOMLA_ROOT" && php cli/joomla.php extension:install --no-interaction --path="$RUNNER_TEMP/baseline/dist/pkg_operaplus-0.3.3.zip")
mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "UPDATE ci_extensions SET enabled=1 WHERE type='plugin' AND folder IN ('fields','editors-xtd') AND element IN ('operaplus_templates','operaplusatlas');"
# Joomla's Uri::base() treats cli-server as CLI; set an explicit site base
# only in the disposable CI installation to avoid /administrator/media URLs.
# Disable first-run onboarding and statistics only in the disposable database.
# Guided tours can redirect the browser away from the page being tested.
mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "UPDATE ci_extensions SET enabled=0 WHERE type='plugin' AND folder='system' AND element IN ('guidedtours','stats');"
php -r '
    $path = $argv[1];
    $config = file_get_contents($path);
    $value = "public " . chr(36) . "live_site = " . var_export("http://127.0.0.1:8080", true) . ";";
    $pattern = "~public\\s+\\x24live_site\\s*=\\s*[^;]*;~";
    $config = preg_replace($pattern, $value, $config, 1, $count);
    if ($count !== 1) { throw new RuntimeException("Missing live_site configuration"); }
    file_put_contents($path, $config);
' "$JOOMLA_ROOT/configuration.php"
# Local ephemeral web server only. CLI installation happens in a separate
# process: do not let its HTTP fixture execute stale cached baseline bytecode.
# Keep the explicit stale PSR-4 map fixture below to test provider resilience.
(cd "$JOOMLA_ROOT" && exec php -d opcache.enable_cli=0 -S 127.0.0.1:8080 -t "$JOOMLA_ROOT") > "$RUNNER_TEMP/joomla-web.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; tail -n 80 "$RUNNER_TEMP/joomla-web.log"' EXIT
for i in {1..30}; do
  if curl -fsS http://127.0.0.1:8080/administrator/index.php >/dev/null; then break; fi
  sleep 1
done
# Seed known public fixtures only in the disposable Joomla installation.
cat > "$RUNNER_TEMP/atlas-fixture.json" <<'ATLAS_FIXTURE'
{"schema_version":1,"source_revision":"aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa","entities":[{"type":"opera","id":"ci-opera","title":"CI opera","subtitle":"CI composer","image":{"url":"https://opera.plus/atlas/assets/images/media/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.webp","alt":"CI portrait","source_url":"https://commons.wikimedia.org/wiki/File:Fixture.jpg","author":"CI author","credit":"CI author","license":"CC-BY-4.0","license_url":"https://creativecommons.org/licenses/by/4.0/","modifications":"Immagine adattata"},"url":"https://opera.plus/atlas/opere/ci-opera/"},{"type":"composer","id":"ci-composer","title":"CI composer","image":{"url":"https://upload.wikimedia.org/fixture.jpg","alt":"Legacy portrait","source_url":"https://commons.wikimedia.org/wiki/File:Fixture.jpg","author":"CI author","credit":"CI author","license":"CC-BY-4.0","license_url":"https://creativecommons.org/licenses/by/4.0/"},"url":"https://opera.plus/atlas/compositori/ci-composer/"},{"type":"theatre","id":"ci-theatre","title":"CI theatre","url":"https://opera.plus/atlas/ci/theatre/"},{"type":"production","id":"ci-production","title":"CI production","url":"https://opera.plus/atlas/ci/theatre/ci-opera/","work_ids":["ci-opera"]},{"type":"festival","id":"ci-festival","title":"CI festival","url":"https://opera.plus/atlas/festival/ci-festival/"}]}
ATLAS_FIXTURE
export ATLAS_FIXTURE="$RUNNER_TEMP/atlas-fixture.json"
export ATLAS_CACHE="$(php -r 'define("_JEXEC", 1); define("JPATH_BASE", $argv[1] . "/administrator"); require JPATH_BASE . "/includes/defines.php"; echo JPATH_CACHE . "/operaplus-atlas-v1.json";' "$JOOMLA_ROOT")"
mkdir -p "$(dirname "$ATLAS_CACHE")"
cp "$ATLAS_FIXTURE" "$ATLAS_CACHE"
php -r 'require $argv[1] . "/libraries/operaplus/src/Index.php"; $refs = OperaPlus\Atlas\Index::load($argv[2], static function () { throw new RuntimeException("Unexpected cache miss"); }); if (!isset($refs["opera:ci-opera"], $refs["composer:ci-composer"], $refs["theatre:ci-theatre"])) { throw new RuntimeException("Fixture cache not readable by installed library"); } echo "Installed library verified fixture cache: " . $argv[2] . PHP_EOL;' "$JOOMLA_ROOT" "$ATLAS_CACHE"
mysql --protocol=TCP -h 127.0.0.1 -u joomla_test joomla_test <<'SQL'
INSERT INTO ci_fields (context,title,name,label,default_value,type,description,state,params,fieldparams,language,created_time,modified_time,access) VALUES
('com_content.article','CI Atlas entities','atlas-entities','CI Atlas entities','','operaplusatlas','',1,'{"display":0,"show_on":""}','{"multiple":1}','*',NOW(),NOW(),1),
('com_content.article','CI Atlas primary','atlas-primary','CI Atlas primary','','operaplusatlas','',1,'{"display":0,"show_on":""}','{"multiple":0}','*',NOW(),NOW(),1);
SQL
node tests/editor-runtime.mjs
# Article saving may clean cache entries. Restore deterministic fixture for Atlas.
cp "$ATLAS_FIXTURE" "$ATLAS_CACHE"
node tests/atlas-field-runtime.mjs


# Simulate a stale extension namespace map BEFORE native update. The package
# installer must restore its mappings, without CI repairing them afterward.
php -r '
    define("_JEXEC", 1);
    define("JPATH_BASE", $argv[1] . "/administrator");
    require JPATH_BASE . "/includes/defines.php";
    $file = JPATH_CACHE . "/autoload_psr4.php";
    if (!is_file($file)) { throw new RuntimeException("Missing Joomla namespace map"); }
    $original = file_get_contents($file);
    $stale = preg_replace("/^.*OperaPlus.*Plugin.*\n/m", "", $original, -1, $removed);
    if ($stale === null) { throw new RuntimeException("Cannot create stale namespace fixture"); }
    if (file_put_contents($file, $stale, LOCK_EX) !== strlen($stale)) {
        throw new RuntimeException("Cannot write stale namespace fixture");
    }
    echo "Stale namespace map fixture: removed " . $removed . " Opera+ plugin mappings.\n";
' "$JOOMLA_ROOT"
# Exercise native upgrade; verify the installed namespace map and files.
bash tests/upgrade-runtime.sh
# A separate PHP HTTP process must observe the newly installed files.
kill "$server" 2>/dev/null || true
wait "$server" 2>/dev/null || true
(cd "$JOOMLA_ROOT" && exec php -d opcache.enable_cli=0 -S 127.0.0.1:8080 -t "$JOOMLA_ROOT") >> "$RUNNER_TEMP/joomla-web.log" 2>&1 &
server=$!
for i in {1..30}; do
  if curl -fsS http://127.0.0.1:8080/administrator/index.php >/dev/null; then break; fi
  sleep 1
done
# Restore the full known catalogue for guest frontend checks after upgrade.
cp "$ATLAS_FIXTURE" "$ATLAS_CACHE"
# If guest rendering fails, repeat only the failing HTTP request with debug enabled
# on this disposable local Joomla instance, and preserve the original failure.
if ! node tests/atlas-context-runtime.mjs; then
  php -r '$p=$argv[1]; $s=file_get_contents($p); $s=preg_replace("~public\\s+\\x24debug\\s*=\\s*[^;]*;~","public ".chr(36)."debug = true;", $s); file_put_contents($p,$s);' "$JOOMLA_ROOT/configuration.php"
  curl -sS "http://127.0.0.1:8080/index.php?option=com_content&view=article&id=2" > dist/editor-runtime/frontend-debug.html
  python3 - <<'PY'
from html.parser import HTMLParser
class P(HTMLParser):
    def handle_data(self,s):
        if s.strip() and any(t in s.lower() for t in ('error','exception','undefined','not found','typeerror','argument','stack trace','class ')):
            print(s.strip()[:600])
p=P();p.feed(open('dist/editor-runtime/frontend-debug.html').read())
PY
  exit 1
fi

# Test the new editor only after the actual native package upgrade.
cp "$ATLAS_FIXTURE" "$ATLAS_CACHE"
ATLAS_EXPECT_ENHANCED=1 node tests/atlas-field-runtime.mjs
cp "$ATLAS_FIXTURE" "$ATLAS_CACHE"

# Exercise the optional menu configuration on the installed, upgraded package.
mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "UPDATE ci_extensions SET enabled=1 WHERE type='plugin' AND folder='system' AND element='operaplus_masthead';"
export CI_MENU_ID="$(mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "SELECT id FROM ci_menu WHERE client_id=0 AND home=1 LIMIT 1")"
node tests/masthead-runtime.mjs

# Real authenticated media upload.
mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "UPDATE ci_extensions SET enabled=1 WHERE type='plugin' AND folder='media-action' AND element='operaplus_imageoptimizer';"
node tests/image-optimizer-runtime.mjs

# Real gallery editor integration (opt-in for the isolated CI runtime).
mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "UPDATE ci_extensions SET enabled=1 WHERE type='plugin' AND folder IN ('editors-xtd','content') AND element='operaplus_gallery';"
node tests/gallery-editor-runtime.mjs
