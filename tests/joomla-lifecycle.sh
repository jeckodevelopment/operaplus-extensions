#!/usr/bin/env bash
# Ephemeral CI database only. Never run against a live Joomla instance.
set -euo pipefail
: "${JOOMLA_ROOT:?Set JOOMLA_ROOT to the isolated test installation}"
test -f "$JOOMLA_ROOT/configuration.php"
packages=(lib_operaplus plg_fields_operaplusatlas mod_operaplus_atlas mod_operaplus_atlas_upcoming mod_operaplus_cta plg_editorsxtd_operaplus_templates plg_system_operaplus_masthead plg_mediaaction_operaplus_imageoptimizer plg_system_operaplus_imagefeedback plg_editorsxtd_operaplus_gallery plg_content_operaplus_gallery plg_system_operaplus_sitemap plg_content_operaplus_editorialbox plg_editorsxtd_operaplus_editorialbox plg_system_operaplus_editorialfeed plg_content_operaplus_tv)
elements=(operaplus operaplusatlas mod_operaplus_atlas mod_operaplus_atlas_upcoming mod_operaplus_cta operaplus_templates operaplus_masthead operaplus_imageoptimizer operaplus_imagefeedback operaplus_gallery operaplus_gallery operaplus_sitemap operaplus_editorialbox operaplus_editorialbox operaplus_editorialfeed operaplus_tv)
types=(library plugin module module module plugin plugin plugin plugin plugin plugin plugin plugin plugin plugin plugin)
groups=("" fields "" "" "" editors-xtd system media-action system editors-xtd content system content editors-xtd system content)
root="$(pwd)"
db() { mysql --protocol=TCP -h 127.0.0.1 -u joomla_test -N -B joomla_test -e "$1"; }
id_for() { db "SELECT extension_id FROM ci_extensions WHERE element='${elements[$1]}' AND type='${types[$1]}' AND folder='${groups[$1]}'"; }
install_one() {
  local i="$1"
  local zips=("$root/dist/${packages[$i]}"-*.zip)
  test "${#zips[@]}" -eq 1
  test -f "${zips[0]}"
  (cd "$JOOMLA_ROOT" && php cli/joomla.php extension:install --no-interaction --path="${zips[0]}")
}
for i in "${!packages[@]}"; do
  install_one "$i"
  id="$(id_for "$i")"
  [[ "$id" =~ ^[0-9]+$ ]]
  echo "Installed ${packages[$i]} as extension $id"
done
test -f "$JOOMLA_ROOT/libraries/operaplus/src/Index.php"
test -f "$JOOMLA_ROOT/libraries/operaplus/src/GalleryStore.php"
test -f "$JOOMLA_ROOT/libraries/operaplus/cli/gallery-audit.php"
(cd "$JOOMLA_ROOT" && php libraries/operaplus/cli/gallery-audit.php)
test -f "$JOOMLA_ROOT/plugins/content/operaplus_gallery/services/provider.php"
test -f "$JOOMLA_ROOT/media/plg_content_operaplus_gallery/js/lightbox.js"
test -f "$JOOMLA_ROOT/plugins/editors-xtd/operaplus_gallery/services/provider.php"
test -f "$JOOMLA_ROOT/media/plg_editors-xtd_operaplus_gallery/js/gallery.js"
test -f "$JOOMLA_ROOT/modules/mod_operaplus_atlas/mod_operaplus_atlas.php"
test -f "$JOOMLA_ROOT/modules/mod_operaplus_atlas_upcoming/mod_operaplus_atlas_upcoming.php"
test -f "$JOOMLA_ROOT/modules/mod_operaplus_cta/mod_operaplus_cta.php"
test -f "$JOOMLA_ROOT/plugins/fields/operaplusatlas/services/provider.php"
test -f "$JOOMLA_ROOT/plugins/editors-xtd/operaplus_templates/services/provider.php"
test -f "$JOOMLA_ROOT/plugins/system/operaplus_masthead/services/provider.php"
test -f "$JOOMLA_ROOT/plugins/system/operaplus_sitemap/services/provider.php"
test -f "$JOOMLA_ROOT/plugins/media-action/operaplus_imageoptimizer/services/provider.php"
test -f "$JOOMLA_ROOT/plugins/system/operaplus_imagefeedback/services/provider.php"
test -f "$JOOMLA_ROOT/media/plg_system_operaplus_imagefeedback/js/feedback.js"
test "$(db "SELECT enabled FROM ci_extensions WHERE element='operaplus_imagefeedback' AND folder='system'")" = 1
test -f "$JOOMLA_ROOT/media/mod_operaplus_cta/css/cta.css"
test -f "$JOOMLA_ROOT/media/plg_editors-xtd_operaplus_templates/js/templates.js"
for i in "${!packages[@]}"; do
  before="$(id_for "$i")"
  install_one "$i"
  after="$(id_for "$i")"
  [[ "$after" =~ ^[0-9]+$ ]]
  # The native library installer replaces the registry entry on reinstall.
  # Other extension types must retain their existing ID.
  if [[ "${types[$i]}" != library ]]; then test "$after" = "$before"; fi
  echo "Reinstalled ${packages[$i]}: $before -> $after"
done
for ((i=${#packages[@]}-1;i>=0;i--)); do
  id="$(id_for "$i")"
  (cd "$JOOMLA_ROOT" && php cli/joomla.php extension:remove "$id" --no-interaction)
  test -z "$(id_for "$i")"
done
echo "All sixteen extensions installed, reinstalled and removed using Joomla's native installer."

# Exercise the Opera+ TV installer with an explicitly configured category.
category_id="$(db "SELECT id FROM ci_categories WHERE extension='com_content' AND published=1 ORDER BY id LIMIT 1")"
[[ "$category_id" =~ ^[0-9]+$ ]]
db "DELETE FROM ci_template_styles WHERE template='operaplus' AND title='CI Opera+ TV category setup'"
db "INSERT INTO ci_template_styles (template, client_id, home, title, params) VALUES ('operaplus', 0, 0, 'CI Opera+ TV category setup', '{\"presentationMode\":\"standard\",\"operaTvCategory\":${category_id}}')"

# Test the cumulative package separately from the individual extensions.
version="$(cat VERSION)"
bundle="$root/dist/pkg_operaplus-$version.zip"
baseline_bundle="$root/dist/pkg_operaplus-2.4.3-baseline.zip"
python3 - "$bundle" "$baseline_bundle" <<'PYBASE'
from zipfile import ZipFile, ZIP_DEFLATED
from pathlib import Path
import sys
source, target = sys.argv[1:3]
with ZipFile(source) as incoming, ZipFile(target, "w", ZIP_DEFLATED) as outgoing:
    for item in incoming.infolist():
        payload = incoming.read(item.filename)
        if item.filename == "pkg_operaplus.xml":
            payload = payload.replace(f"<version>{Path(source).stem.removeprefix('pkg_operaplus-')}</version>".encode(), b"<version>2.4.3</version>")
        outgoing.writestr(item, payload)
PYBASE
(cd "$JOOMLA_ROOT" && php cli/joomla.php extension:install --no-interaction --path="$baseline_bundle")
pkg_id="$(db "SELECT extension_id FROM ci_extensions WHERE element='pkg_operaplus' AND type='package'")"
[[ "$pkg_id" =~ ^[0-9]+$ ]]
echo "Cumulative package installed as $pkg_id; configured Opera+ TV category is $category_id"
for i in "${!packages[@]}"; do
  id="$(id_for "$i")"
  [[ "$id" =~ ^[0-9]+$ ]]
  test "$(db "SELECT package_id FROM ci_extensions WHERE extension_id=$id")" = "$pkg_id"
done
tv_field_id="$(db "SELECT id FROM ci_fields WHERE name='opera-tv-youtube' AND context='com_content.article'")"
echo "Opera+ TV field ID: ${tv_field_id:-missing}; assigned categories: $(db "SELECT GROUP_CONCAT(category_id ORDER BY category_id) FROM ci_fields_categories WHERE field_id=COALESCE(NULLIF('$tv_field_id',''),0)")"
find "$JOOMLA_ROOT" -path '*/logs/*' -type f -exec grep -H 'OP-TV-SETUP-01' {} + || true
[[ "$tv_field_id" =~ ^[0-9]+$ ]]
test "$(db "SELECT COUNT(*) FROM ci_fields_categories WHERE field_id=$tv_field_id AND category_id=$category_id")" = 1
# Simulate an upgrade from 2.4.3 and a field left in the exact partial
# state reported: field exists, but its category association is missing.
db "DELETE FROM ci_fields_categories WHERE field_id=$tv_field_id"
(cd "$JOOMLA_ROOT" && php cli/joomla.php extension:install --no-interaction --path="$bundle")
tv_field_after="$(db "SELECT id FROM ci_fields WHERE name='opera-tv-youtube' AND context='com_content.article'")"
tv_categories_after="$(db "SELECT GROUP_CONCAT(category_id ORDER BY category_id) FROM ci_fields_categories WHERE field_id=$tv_field_id")"
echo "Opera+ TV retry result: field=${tv_field_after:-missing}; assigned categories: ${tv_categories_after:-none}"
find "$JOOMLA_ROOT" -path '*/logs/*' -type f -exec grep -H 'OP-TV-SETUP-01' {} + || true
test "$tv_field_after" = "$tv_field_id"
test "$(db "SELECT COUNT(*) FROM ci_fields_categories WHERE field_id=$tv_field_id AND category_id=$category_id")" = 1
test -f "$JOOMLA_ROOT/media/mod_operaplus_atlas/css/atlas.css"
(cd "$JOOMLA_ROOT" && php cli/joomla.php extension:remove "$pkg_id" --no-interaction)
for i in "${!packages[@]}"; do test -z "$(id_for "$i")"; done
db "DELETE FROM ci_template_styles WHERE template='operaplus' AND title='CI Opera+ TV category setup'"
echo "Cumulative package installed with all sixteen children, Opera+ TV category field association verified and removed cleanly."
