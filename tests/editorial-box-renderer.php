<?php
declare(strict_types=1);
define('_JEXEC', 1);
require __DIR__ . '/../lib_operaplus/src/EditorialBoxRenderer.php';
use OperaPlus\EditorialBox\Renderer;
function check(bool $condition, string $name): void
{
    if (!$condition) {
        throw new RuntimeException($name);
    }
}
$id = str_repeat('a', 32);
$token = '<p>{operabox:' . $id . '}</p>';
$row = ['id'=>$id,'type'=>'detail','title'=>'<Title>','body'=>'<p><strong>Text</strong> <a href="https://example.com" onclick="bad()">link</a><a href="javascript:alert(1)">bad</a><script>alert(1)</script></p>','signature'=>'A & B'];
$html = Renderer::box($row, ['detail'=>'Context']);
check(str_contains($html, '<aside'), 'semantic aside');
check(str_contains($html, '&lt;Title&gt;'), 'title escape');
check(str_contains($html, '<strong>Text</strong>'), 'formatting');
check(str_contains($html, 'href="https://example.com"'), 'safe link');
check(!str_contains($html, 'onclick') && !str_contains($html, 'javascript:') && !str_contains($html, '<script'), 'unsafe input');
check(str_contains($html, 'A &amp; B'), 'signature escape');
check(Renderer::replace($token . $token, fn($id) => 'BOX') === 'BOX', 'duplicate placement');
check(Renderer::replace('<pre>' . $token . '</pre>', fn($id) => 'BOX') === '<pre>' . $token . '</pre>', 'literal example');
check(Renderer::replace('<!--' . $token . '-->', fn($id) => 'BOX') === '<!--' . $token . '-->', 'comment');
check(Renderer::replace($token, fn($id) => '') === '', 'orphan removal');
check(Renderer::index([$row,$row]) === [], 'duplicate identifiers');
check(isset(Renderer::index([$row])[$id]), 'stable index');
check(Renderer::box(array_replace($row,['type'=>'unknown']), []) === '', 'unknown type');
check(Renderer::box(array_replace($row,['body'=>'<p> </p>']), []) === '', 'empty body');
check(Renderer::stripReferences('Before ' . strip_tags($token) . ' after') === 'Before  after', 'plain preview/index token removal');
check(Renderer::stripReferences('<p>Before</p>' . $token . '<p>After</p>') === '<p>Before</p><p>After</p>', 'preview block removal');
$image = '<figure style="width:3000px"><img src="images/photo.webp#joomlaImage://local-images/photo.webp?width=2400&amp;height=1600" alt="A &amp; B" width="2400" height="1600" style="width:3000px" onerror="bad()" srcset="//bad.example/a.jpg"><figcaption>Caption</figcaption></figure>';
$clean = Renderer::sanitize($image);
check(str_contains($clean, '<figure><img src="images/photo.webp" alt="A &amp; B" width="2400" height="1600" loading="lazy" decoding="async"><figcaption>Caption</figcaption></figure>'), 'native image and caption');
check(!str_contains($clean, 'style=') && !str_contains($clean, 'onerror') && !str_contains($clean, 'srcset'), 'image unsafe attributes removed');
foreach (['javascript:alert(1)','data:image/png;base64,abc','//evil.example/x.jpg','https://evil.example/x.jpg','images/../x.jpg','images/%2e%2e/x.jpg','images%2fx.jpg','images/a.svg','images/a.php','images/a.jpg?x=1','images/%252e%252e/a.jpg'] as $src) {
    check(!str_contains(Renderer::sanitize('<img src="' . $src . '">'), '<img'), 'unsafe image ' . $src);
}
check(str_contains(Renderer::sanitize('<img src="/subsite/images/a%20b.jpg" width="100%" height="-10">'), 'src="/subsite/images/a%20b.jpg" alt="" loading'), 'safe subsite URL, invalid sizes omitted');
check(str_contains(Renderer::box(array_replace($row,['body'=>'<img src="images/photo.png">']), []), '<img '), 'image-only box');
check(Renderer::box(array_replace($row,['body'=>'<img src="data:image/png;base64,abc">']), []) === '', 'invalid image-only box');
foreach (['https://user:pass@example.com/path', 'https:///example.com', 'https:example.com', '//example.com', 'javascript:alert(1)', 'data:text/html,test'] as $href) {
    check(!str_contains(Renderer::sanitize('<a href="' . $href . '">Link</a>'), '<a '), 'Unsafe link rejected');
}
foreach (['https://example.com/a', '/magazine', '../magazine', '#section', '?page=2', 'mailto:info@example.com'] as $href) {
    check(str_contains(Renderer::sanitize('<a href="' . $href . '">Link</a>'), '<a '), 'Ordinary editorial link preserved');
}
echo "Editorial box renderer OK\n";
