#!/usr/bin/env bash
# HTTP acceptance of the package installed in the disposable Joomla CI instance.
set -euo pipefail
test -n "$JOOMLA_ROOT"
test -n "$RUNNER_TEMP"
work="$(mktemp -d "$RUNNER_TEMP/sitemap-acceptance.XXXXXX")"
mkdir -p dist/editor-runtime
db() { mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "$1"; }
cp "$JOOMLA_ROOT/configuration.php" "$work/configuration.php"
server=''
cleanup() {
  if [[ -n "$server" ]]; then
    kill "$server" 2>/dev/null || true
    wait "$server" 2>/dev/null || true
  fi
  cp "$work/configuration.php" "$JOOMLA_ROOT/configuration.php"
  db "UPDATE ci_extensions SET enabled=0 WHERE type='plugin' AND folder='system' AND element='operaplus_sitemap'" || true
  tail -n 40 "$work/server.log" 2>/dev/null || true
}
trap cleanup EXIT
db "UPDATE ci_extensions SET enabled=1,params=JSON_SET(params,'$.origin','https://example.invalid','$.external','/atlas/sitemap.xml','$.exclude_menu','','$.exclude_category','') WHERE type='plugin' AND folder='system' AND element='operaplus_sitemap'"
php -r '
$p=$argv[1]; $s=file_get_contents($p);
foreach (["sef"=>true,"sef_rewrite"=>true,"offline"=>false,"robots"=>"","live_site"=>"http://127.0.0.1:8081"] as $k=>$v) {
    $pattern="~public\\s+\\x24".preg_quote($k,"~")."\\s*=\\s*[^;]*;~";
    $replacement="public ".chr(36).$k." = ".var_export($v,true).";";
    $s=preg_replace($pattern,$replacement,$s,1,$count);
    if ($count!==1) throw new RuntimeException("Missing config key: ".$k);
}
file_put_contents($p,$s);
' "$JOOMLA_ROOT/configuration.php"
cat > "$work/router.php" <<'PHP'
<?php
// The built-in test server does not rewrite dotted XML paths by default.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/sitemap.xml' || $path === '/sitemap-content.xml') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = getenv('JOOMLA_ROOT') . '/index.php';
    require $_SERVER['SCRIPT_FILENAME'];
    return true;
}
return false;
PHP
(cd "$JOOMLA_ROOT" && exec php -d opcache.enable_cli=0 -S 127.0.0.1:8081 -t "$JOOMLA_ROOT" "$work/router.php") > "$work/server.log" 2>&1 &
server=$!
base=http://127.0.0.1:8081
for i in {1..30}; do
  if curl -fsS "$base/administrator/index.php" >/dev/null 2>&1; then break; fi
  sleep 1
done
for name in sitemap sitemap-content; do
  file="dist/editor-runtime/$name"
  code="$(curl -sS -D "$file.headers" -o "$file.xml" -w '%{http_code}' "$base/$name.xml")"
  echo "$name.xml HTTP $code"
  test "$code" = 200
  grep -iq '^Content-Type: application/xml' "$file.headers"
  etag="$(sed -n 's/^[Ee][Tt][Aa][Gg]:[[:space:]]*//p' "$file.headers" | tr -d '\r')"
  test -n "$etag"
  test "$(curl -sS -I -o /dev/null -w '%{http_code}' "$base/$name.xml")" = 200
  test "$(curl -sS -H "If-None-Match: $etag" -o /dev/null -w '%{http_code}' "$base/$name.xml")" = 304
done
python3 - <<'PY'
import pathlib, xml.etree.ElementTree as ET
p = pathlib.Path('dist/editor-runtime')
ns = {'s': 'http://www.sitemaps.org/schemas/sitemap/0.9'}
index = ET.parse(p/'sitemap.xml').getroot()
content = ET.parse(p/'sitemap-content.xml').getroot()
assert index.tag == '{'+ns['s']+'}sitemapindex', index.tag
assert content.tag == '{'+ns['s']+'}urlset', content.tag
assert 'https://example.invalid/sitemap-content.xml' in [x.text for x in index.findall('s:sitemap/s:loc', ns)]
urls = [x.text for x in content.findall('s:url/s:loc', ns)]
assert 'https://example.invalid/' in urls, urls
assert all(u.startswith('https://example.invalid/') and '?' not in u for u in urls)
print('Installed HTTP sitemap contains', len(urls), 'public URL(s).')
PY
