<?php
declare(strict_types=1);

namespace Joomla\CMS {
    class Factory {
        public static function getContainer(): object {
            return new class {
                public function get(string $name): object {
                    return new class {
                        public function loadUserById(int $id): object {
                            return new class {
                                public function getAuthorisedViewLevels(): array { return [1]; }
                            };
                        }
                    };
                }
            };
        }
    }
}
namespace Joomla\CMS\Plugin {
    class CMSPlugin {
        public object $params;
        public function getApplication(): object {
            return new class {
                public function get(string $key, mixed $default = null): mixed { return $default; }
            };
        }
    }
}
namespace Joomla\Database {
    trait DatabaseAwareTrait {
        private object $db;
        public function setDatabase(object $db): void { $this->db = $db; }
        public function getDatabase(): object { return $this->db; }
    }
}
namespace Joomla\Event {
    interface SubscriberInterface {}
}
namespace Joomla\CMS\Router {
    class Route {
        const TLS_IGNORE = 0;
        public static function link(string $client, string $url, ...$args): string {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            return match ((int) ($query['Itemid'] ?? 0)) {
                2 => '/',
                3 => '/magazine',
                default => '/unexpected',
            } . (isset($query['id']) ? '/article-' . (int) $query['id'] : '');
        }
    }
}
namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../plg_system_operaplus_sitemap/src/Sitemap.php';
    require __DIR__ . '/../plg_system_operaplus_sitemap/src/Extension/SitemapPlugin.php';
    use OperaPlus\Plugin\System\Sitemap\Sitemap;
    use OperaPlus\Plugin\System\Sitemap\Extension\SitemapPlugin;

    final class Query {
        public string $table = '', $condition = '';
        public int $limit = 0;
        public function select(string $columns): self { return $this; }
        public function from(string $table): self { $this->table = $table; return $this; }
        public function where(string $condition): self { $this->condition = $condition; return $this; }
        public function setLimit(int $limit, int $offset = 0): self {
            if ($offset !== 0) throw new RuntimeException('Unexpected offset');
            $this->limit = $limit; return $this;
        }
    }
    function check(bool $ok, string $message): void {
        if (!$ok) throw new RuntimeException($message);
    }
    $db = new class {
        private Query $query;
        public function createQuery(): Query { return new Query(); }
        public function quoteName(string $name): string { return $name; }
        public function setQuery(Query $query): self {
            check($query->limit === Sitemap::MAX_CANDIDATES + 1, 'Missing bounded query');
            $this->query = $query; return $this;
        }
        public function loadObjectList(string $key): array {
            $base = ['access'=>1, 'published'=>1, 'parent_id'=>1, 'type'=>'component', 'home'=>0, 'params'=>'{}'];
            return match ($this->query->table) {
                '#__menu' => [
                    2=>(object) array_replace($base,['home'=>1,'link'=>'index.php?option=com_content&view=featured']),
                    3=>(object) array_replace($base,['link'=>'index.php?option=com_content&view=category&id=2']),
                ],
                '#__categories' => [2=>(object) $base],
                '#__content' => $this->articles(),
                default => throw new RuntimeException('Unexpected table'),
            };
        }
        private function articles(): array {
            check($this->query->condition === 'state = 1 AND access IN (1)', 'Missing guest SQL filter');
            return [
                10=>(object) ['access'=>1,'state'=>1,'catid'=>2,'alias'=>'public'],
                11=>(object) ['access'=>2,'state'=>1,'catid'=>2,'alias'=>'private'],
            ];
        }
    };
    $plugin = new SitemapPlugin();
    $plugin->params = new class {
        public function get(string $name, mixed $default = null): mixed { return $default; }
    };
    $plugin->setDatabase($db);
    $method = new ReflectionMethod($plugin, 'entries');
    $entries = $method->invoke($plugin, 'https://example.invalid');
    check(array_key_exists('https://example.invalid/', $entries), 'Missing public home');
    check(array_key_exists('https://example.invalid/magazine', $entries), 'Missing public category');
    check(array_key_exists('https://example.invalid/magazine/article-10', $entries), 'Missing public article');
    check(count($entries) === 3, 'Unexpected or private entries');
    $xml = simplexml_load_string(Sitemap::xml($entries));
    check($xml !== false && count($xml->url) === 3, 'Content sitemap unexpectedly empty');
    echo "Sitemap content query contract and populated XML passed.\n";
}
