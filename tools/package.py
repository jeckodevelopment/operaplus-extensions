"""Build sixteen individual packages and the cumulative Joomla package."""
from pathlib import Path
from datetime import date
import hashlib
import re
import xml.etree.ElementTree as ET
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
DIST.mkdir(exist_ok=True)
version = (ROOT / "VERSION").read_text().strip()
assert re.fullmatch(r"\d+\.\d+\.\d+", version)
release_date = (ROOT / 'RELEASE_DATE').read_text().strip()
assert date.fromisoformat(release_date).isoformat() == release_date
def safe_source(path, base):
    if not path.is_relative_to(base):
        raise ValueError(f"Outside package root: {path}")
    relative = path.relative_to(base)
    if path.resolve() != base.resolve() / relative or any(part in (".git", ".github", "__pycache__", "node_modules", ".env") or part.startswith(".") for part in relative.parts):
        raise ValueError(f"Unsafe package source: {path}")
    if not path.is_file() or path.is_symlink():
        raise ValueError(f"Not a regular package file: {path}")
    return path

def write_entry(archive, path, base, name):
    safe_source(path, base)
    target = Path(name)
    if target.is_absolute() or ".." in target.parts or "\\" in str(target):
        raise ValueError(f"Unsafe archive path: {name}")
    entry = ZipInfo(target.as_posix(), (1980, 1, 1, 0, 0, 0))
    entry.external_attr = 0o100644 << 16
    entry.compress_type = ZIP_DEFLATED
    archive.writestr(entry, path.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)

def verify_archive(path):
    with ZipFile(path) as archive:
        names = archive.namelist()
        assert len(names) == len(set(names))
        assert archive.testzip() is None

packages = {"lib_operaplus": "operaplus.xml",
            "mod_operaplus_atlas": "mod_operaplus_atlas.xml",
            "mod_operaplus_atlas_upcoming": "mod_operaplus_atlas_upcoming.xml",
            "plg_fields_operaplusatlas": "operaplusatlas.xml",
            "mod_operaplus_cta": "mod_operaplus_cta.xml",
            "plg_editorsxtd_operaplus_templates": "operaplus_templates.xml",
            "plg_system_operaplus_masthead": "operaplus_masthead.xml",
            "plg_mediaaction_operaplus_imageoptimizer": "operaplus_imageoptimizer.xml",
            "plg_system_operaplus_imagefeedback": "operaplus_imagefeedback.xml",
            "plg_editorsxtd_operaplus_gallery": "operaplus_gallery.xml",
            "plg_content_operaplus_gallery": "operaplus_gallery.xml",
            "plg_system_operaplus_sitemap": "operaplus_sitemap.xml",
            "plg_content_operaplus_editorialbox": "operaplus_editorialbox.xml",
            "plg_editorsxtd_operaplus_editorialbox": "operaplus_editorialbox.xml",
            "plg_system_operaplus_editorialfeed": "operaplus_editorialfeed.xml",
            "plg_content_operaplus_tv": "operaplus_tv.xml"}
for name, manifest in packages.items():
    folder = ROOT / name
    tree = ET.parse(folder / manifest).getroot()
    assert tree.tag == "extension"
    for item in tree.findall("./files/*") + tree.findall("./languages/language"):
        assert (folder / item.text.strip()).exists(), (name, item.text)
    for media in tree.findall("./media"):
        for item in media:
            assert (folder / media.attrib["folder"] / item.text.strip()).exists(), (name, item.text)
    assert tree.findtext("version") == version, name
    assert tree.findtext("creationDate") == release_date, name
    with ZipFile(DIST / f"{name}-{version}.zip", "w", ZIP_DEFLATED) as archive:
        for file in sorted(folder.rglob("*")):
            if file.is_symlink():
                raise ValueError(f'Symbolic link in package: {file}')
            if file.is_file():
                write_entry(archive, file, folder, file.relative_to(folder))
    verify_archive(DIST / f"{name}-{version}.zip")
    print(name, version)

manifest = ROOT / "pkg_operaplus" / "pkg_operaplus.xml"
package = ET.parse(manifest).getroot()
assert package.attrib["type"] == "package"
assert package.findtext("version") == version
assert package.findtext("creationDate") == release_date
expected = {f"{name}-{version}.zip" for name in packages}
assert {f.text.strip() for f in package.findall("./files/file")} == expected
filename = f"pkg_operaplus-{version}.zip"
with ZipFile(DIST / filename, "w", ZIP_DEFLATED) as archive:
    write_entry(archive, manifest, manifest.parent, "pkg_operaplus.xml")
    script = package.findtext("scriptfile")
    if script:
        assert (manifest.parent / script).is_file()
        write_entry(archive, manifest.parent / script, manifest.parent, script)
    for item in package.findall("./files/file"):
        write_entry(archive, DIST / item.text.strip(), DIST, "packages/" + item.text.strip())
verify_archive(DIST / filename)

# Generated feed is published only with a stable GitHub release.
updates = ET.Element("updates")
update = ET.SubElement(updates, "update")
for key, value in {"name":"Opera+ Extensions", "description":"Opera+ editorial extensions for Joomla 6",
                   "element":"pkg_operaplus", "type":"package", "client":"site", "version":version,
                   "sha256":hashlib.sha256((DIST / filename).read_bytes()).hexdigest()}.items():
    ET.SubElement(update, key).text = value
download = ET.SubElement(ET.SubElement(update,"downloads"),"downloadurl",{"type":"full","format":"zip"})
download.text = f"https://github.com/jeckodevelopment/operaplus-extensions/releases/download/v{version}/{filename}"
ET.SubElement(update,"targetplatform",{"name":"joomla","version":r"6\..*"})
ET.SubElement(update,"php_minimum").text = "8.3.0"
ET.SubElement(ET.SubElement(update,"tags"),"tag").text = "alpha" if version.startswith("0.") else "stable"
ET.indent(updates)
ET.ElementTree(updates).write(DIST / "updates.xml",encoding="utf-8",xml_declaration=True)
print("pkg_operaplus", version)
