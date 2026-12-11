<?php
declare(strict_types=1);
define('_JEXEC', 1);
require __DIR__ . '/../lib_operaplus/src/GalleryErrors.php';
use OperaPlus\Gallery\Errors;

function check(bool $ok): void {
    if (!$ok) throw new RuntimeException('Diagnostic boundary assertion failed');
}
check(Errors::conversionReason('Image conversion failed: memory') === 'memory');
check(Errors::conversionReason('Thumbnail conversion failed: encoder') === 'encoder');
foreach (['Image conversion failed: secret', 'Image conversion failed: memory /private/path', "Image conversion failed: memory\n", 'SQL error'] as $message) {
    check(Errors::conversionReason($message) === null);
}
check(Errors::allowedDetail('Media (upload_mime)', 'Media', 'Conversion'));
check(Errors::allowedDetail('Conversion (invalid-image)', 'Media', 'Conversion'));
foreach (['Media (/private/path)', 'Media (upload_mime) secret', 'Conversion (unknown-secret)', "Conversion (memory)\n", 'DB failure'] as $message) {
    check(!Errors::allowedDetail($message, 'Media', 'Conversion'));
}
foreach (['pkg_operaplus/script.php', 'plg_system_operaplus_editorialfeed/src/Extension/EditorialFeedPlugin.php', 'plg_system_operaplus_sitemap/src/Extension/SitemapPlugin.php'] as $path) {
    $source = file_get_contents(dirname(__DIR__) . '/' . $path);
    check(!preg_match('/Log::add\([^;]*->getMessage\(/s', $source));
}
echo "Gallery public diagnostic and logging boundaries passed.\n";
