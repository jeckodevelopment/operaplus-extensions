#!/usr/bin/env bash
# Only invoked against the isolated CI Joomla database/server.
set -euo pipefail
: "${JOOMLA_ROOT:?}"
root="$(pwd)"
version="$(cat VERSION)"
db() { mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "$1"; }
package="$(db "SELECT extension_id FROM ci_extensions WHERE element='pkg_operaplus' AND type='package'")"
[[ "$package" =~ ^[0-9]+$ ]]
site="$(db "SELECT s.update_site_id FROM ci_update_sites s JOIN ci_update_sites_extensions x ON x.update_site_id=s.update_site_id WHERE x.extension_id=$package AND s.location='https://github.com/jeckodevelopment/operaplus-extensions/releases/latest/download/updates.xml'")"
[[ "$site" =~ ^[0-9]+$ ]]
# Same generated feed, served locally. No network dependencies or production changes.
cp "$root/dist/updates.xml" "$JOOMLA_ROOT/ci-update-feed.xml"
db "UPDATE ci_update_sites SET enabled=0; UPDATE ci_update_sites SET enabled=1,location='http://127.0.0.1:8080/ci-update-feed.xml',last_check_timestamp=0 WHERE update_site_id=$site"
(cd "$JOOMLA_ROOT" && php cli/joomla.php update:extensions:check --no-interaction)
test "$(db "SELECT version FROM ci_updates WHERE extension_id=$package")" = "$version"
db "UPDATE ci_update_sites SET location='https://github.com/jeckodevelopment/operaplus-extensions/releases/latest/download/updates.xml' WHERE update_site_id=$site"
rm "$JOOMLA_ROOT/ci-update-feed.xml"
# Seed an actual module instance with contextual configuration and all-page assignment.
db "INSERT INTO ci_modules (title,position,published,module,access,showtitle,params,client_id,language) VALUES ('CI Atlas contextual','sidebar-right',1,'mod_operaplus_atlas',1,0,'{\"mode\":\"context\",\"field_name\":\"atlas-entities\",\"primary_field\":\"atlas-primary\",\"show_all\":0,\"hide_empty\":1,\"cache\":0}',0,'*'); INSERT INTO ci_modules_menu (moduleid,menuid) VALUES (LAST_INSERT_ID(),0)"
module="$(db "SELECT id FROM ci_modules WHERE title='CI Atlas contextual'")"
[[ "$module" =~ ^[0-9]+$ ]]
article="$(db "SELECT id FROM ci_content WHERE title='CI Atlas field test'")"
[[ "$article" =~ ^[0-9]+$ ]]
before="$(db "SELECT field_id,item_id,value FROM ci_fields_values WHERE item_id='$article' ORDER BY field_id,value")"
test -n "$before"
settings="$(db "SELECT params FROM ci_modules WHERE id=$module")"
# Adopt the previously standalone sitemap without losing its state or settings.
standalone="$(mktemp -d)"
git archive 6ec2028ac67101a021b68d3dd74a4a5ceb47267e:plg_system_operaplus_sitemap | tar -x -C "$standalone"
(cd "$standalone" && zip -qr "$RUNNER_TEMP/sitemap-1.0.0.zip" .)
(cd "$JOOMLA_ROOT" && php cli/joomla.php extension:install --no-interaction --path="$RUNNER_TEMP/sitemap-1.0.0.zip")
rm -rf "$standalone"
test "$(db "SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache,'$.version')) FROM ci_extensions WHERE type='plugin' AND folder='system' AND element='operaplus_sitemap'")" = 1.0.0
db "UPDATE ci_extensions SET enabled=1, params='{\"origin\":\"https://opera.plus\",\"external\":\"/atlas/sitemap.xml\",\"exclude_menu\":\"77\"}' WHERE type='plugin' AND folder='system' AND element='operaplus_sitemap'"
sitemap_id="$(db "SELECT extension_id FROM ci_extensions WHERE type='plugin' AND folder='system' AND element='operaplus_sitemap'")"
sitemap_settings="$(db "SELECT params FROM ci_extensions WHERE extension_id=$sitemap_id")"
(cd "$JOOMLA_ROOT" && php cli/joomla.php extension:install --no-interaction --path="$root/dist/pkg_operaplus-$version.zip")
test "$(db "SELECT extension_id FROM ci_extensions WHERE type='plugin' AND folder='system' AND element='operaplus_sitemap'")" = "$sitemap_id"
test "$(db "SELECT params FROM ci_extensions WHERE extension_id=$sitemap_id")" = "$sitemap_settings"
test "$(db "SELECT enabled FROM ci_extensions WHERE extension_id=$sitemap_id")" = 1
test "$(db "SELECT package_id FROM ci_extensions WHERE extension_id=$sitemap_id")" = "$package"
# Keep unrelated editor runtime tests isolated from this opt-in plugin.
db "UPDATE ci_extensions SET enabled=0 WHERE extension_id=$sitemap_id"
test "$(db "SELECT extension_id FROM ci_extensions WHERE element='pkg_operaplus' AND type='package'")" = "$package"
test "$(db "SELECT COUNT(*) FROM ci_extensions WHERE package_id=$package AND JSON_UNQUOTE(JSON_EXTRACT(manifest_cache,'$.version'))='$version'")" = 14
test "$(db "SELECT field_id,item_id,value FROM ci_fields_values WHERE item_id='$article' ORDER BY field_id,value")" = "$before"
test "$(db "SELECT params FROM ci_modules WHERE id=$module")" = "$settings"
test "$(db "SELECT COUNT(*) FROM ci_modules_menu WHERE moduleid=$module AND menuid=0")" = 1
test "$(db "SELECT COUNT(*) FROM ci_extensions WHERE enabled=1 AND element IN ('operaplusatlas','operaplus_templates') AND type='plugin'")" = 2
# Check exact installed provider bytes, not only the database manifest version.
for mapping in 'fields/operaplusatlas:plg_fields_operaplusatlas' 'editors-xtd/operaplus_templates:plg_editorsxtd_operaplus_templates' 'system/operaplus_masthead:plg_system_operaplus_masthead' 'media-action/operaplus_imageoptimizer:plg_mediaaction_operaplus_imageoptimizer' 'system/operaplus_imagefeedback:plg_system_operaplus_imagefeedback' 'editors-xtd/operaplus_gallery:plg_editorsxtd_operaplus_gallery' 'content/operaplus_gallery:plg_content_operaplus_gallery' 'system/operaplus_sitemap:plg_system_operaplus_sitemap' 'content/operaplus_editorialbox:plg_content_operaplus_editorialbox' 'editors-xtd/operaplus_editorialbox:plg_editorsxtd_operaplus_editorialbox' 'system/operaplus_editorialfeed:plg_system_operaplus_editorialfeed'; do
  installed="$JOOMLA_ROOT/plugins/${mapping%%:*}/services/provider.php"
  expected="$root/${mapping#*:}/services/provider.php"
  cmp "$expected" "$installed"
  diff -qr "$root/${mapping#*:}/src" "$JOOMLA_ROOT/plugins/${mapping%%:*}/src"
done
# Inspect Joomla's generated map, not a CI-generated replacement.
php -r '
    define("_JEXEC", 1);
    define("JPATH_BASE", $argv[1] . "/administrator");
    require JPATH_BASE . "/includes/defines.php";
    $map = require JPATH_CACHE . "/autoload_psr4.php";
    foreach (["Fields\\Atlas", "EditorsXtd\\Templates", "System\\Masthead", "MediaAction\\ImageOptimizer", "System\\ImageFeedback", "EditorsXtd\\Gallery", "Content\\Gallery", "System\\Sitemap"] as $suffix) {
        $key = "OperaPlus\\Plugin\\" . $suffix . "\\";
        if (!isset($map[$key]) || !is_dir($map[$key][0])) {
            throw new RuntimeException("Missing installed namespace: " . $key);
        }
    }
    echo "Installed namespace map verified.\n";
' "$JOOMLA_ROOT"
echo "Installed plugin providers and sources match the built source."
echo "Native update discovery and 0.3.3 -> $version upgrade preserved package, module settings, menu assignment, enabled plugins and article associations."
