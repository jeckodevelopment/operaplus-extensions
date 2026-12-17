<?php
declare(strict_types=1);
namespace Joomla\CMS\Language {
    final class Text {
        public static function _(string $key): string {
            return ['MOD_OPERAPLUS_ATLAS_UPCOMING_HEADING'=>'Prossimamente in scena',
                'MOD_OPERAPLUS_ATLAS_UPCOMING_CTA'=>'Tutte le opere in scena su Opera+ Atlas',
                'MOD_OPERAPLUS_ATLAS_UPCOMING_EMPTY'=>'Nessuna rappresentazione disponibile.'][$key] ?? $key;
        }
    }
}
namespace Joomla\CMS\HTML {
    final class HTMLHelper {
        public static function _(string $key, string $value, string $format, bool $tz): string {
            return '17 dicembre 2026';
        }
    }
}
namespace {
    define('_JEXEC', 1);
    $params = new class {
        public function get(string $name, mixed $default): mixed { return $default; }
    };
    $sample = ['url'=>'https://opera.plus/atlas/torino/teatro-regio/tosca/', 'title'=>'Tosca',
        'composer'=>'Giacomo Puccini', 'venue'=>'Teatro Regio', 'municipality'=>'Torino',
        'date'=>'2026-12-17', 'image'=>['url'=>'data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20300%20400%22%3E%3Crect%20width%3D%22300%22%20height%3D%22400%22%20fill%3D%22%23632b3a%22%2F%3E%3C%2Fsvg%3E']];
    $fixture = [$sample, array_replace($sample,['title'=>'Il barbiere di Siviglia','composer'=>'Gioachino Rossini']),
        array_replace($sample,['title'=>'Cavalleria rusticana / Pagliacci','composer'=>'Pietro Mascagni · Ruggero Leoncavallo','image'=>null]),
        array_replace($sample,['title'=>'La traviata <test>','composer'=>'Giuseppe Verdi'])];
    ?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Upcoming module visual fixtures</title><style>
    *{box-sizing:border-box}body{margin:0;padding:16px;background:#fff;font:16px system-ui;color:#222}body.dark{background:#171316;color:#f3ece1}main{max-width:1100px;margin:auto;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,300px);gap:20px}.fixture{min-width:0}.wide{grid-column:1/-1}.narrow{width:240px;max-width:100%}@media(max-width:700px){main{grid-template-columns:minmax(0,1fr)}}
    body.operaplus.theme-light .op-sidebar a:not(.op-button):not(.btn){color:#632b3a!important}body.operaplus.theme-light .op-sidebar :is(h2,h3,p,span){color:#30232a}body.operaplus .op-sidebar h2{font-size:60px}
    <?php readfile(__DIR__ . '/../mod_operaplus_atlas_upcoming/media/css/upcoming.css'); ?>
    </style></head><body class="operaplus theme-light"><main>
    <?php foreach (['grid','list','narrow','empty'] as $case) :
        $layout = $case === 'grid' ? 'grid' : 'list'; $columns = 4;
        $items = $case === 'empty' ? [] : $fixture; ?>
        <div class="fixture <?php echo $case === 'grid' ? 'wide' : ($case === 'narrow' ? 'narrow op-sidebar' : 'op-sidebar'); ?>" data-case="<?php echo $case; ?>">
        <?php require __DIR__ . '/../mod_operaplus_atlas_upcoming/tmpl/default.php'; ?>
        </div>
    <?php endforeach; ?>
    </main></body></html><?php
}
