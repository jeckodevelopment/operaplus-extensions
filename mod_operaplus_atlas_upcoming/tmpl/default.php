<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$e = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$heading = trim((string) $params->get('heading', '')) ?: Text::_('MOD_OPERAPLUS_ATLAS_UPCOMING_HEADING');
$cta = trim((string) $params->get('cta', '')) ?: Text::_('MOD_OPERAPLUS_ATLAS_UPCOMING_CTA');
?>
<section class="op-upcoming op-upcoming--<?php echo $e($layout); ?>" aria-label="<?php echo $e($heading); ?>">
    <header class="op-upcoming-header">
        <p class="op-upcoming-kicker">Opera+ Atlas</p>
        <h2 class="op-upcoming-heading"><?php echo $e($heading); ?></h2>
    </header>
    <?php if (!$items) : ?>
        <p class="op-upcoming-empty"><?php echo Text::_('MOD_OPERAPLUS_ATLAS_UPCOMING_EMPTY'); ?></p>
    <?php else : ?>
        <ul class="op-upcoming-items op-upcoming-<?php echo $e($layout); ?> op-upcoming-cols-<?php echo $columns; ?>">
            <?php foreach ($items as $item) : ?>
                <li class="op-upcoming-item">
                    <a class="op-upcoming-card" href="<?php echo $e($item['url']); ?>">
                        <span class="op-upcoming-art">
                            <?php if ($item['image']) : ?>
                                <img src="<?php echo $e($item['image']['url']); ?>" alt="" loading="lazy" decoding="async">
                            <?php else : ?>
                                <span class="op-upcoming-placeholder" aria-hidden="true">Opera+<br>Atlas</span>
                            <?php endif; ?>
                        </span>
                        <span class="op-upcoming-copy">
                            <span class="op-upcoming-title"><?php echo $e($item['title']); ?></span>
                            <span class="op-upcoming-composer"><?php echo $e($item['composer']); ?></span>
                            <span class="op-upcoming-meta">
                                <span class="op-upcoming-venue"><?php echo $e($item['venue']); ?></span>
                                <span class="op-upcoming-city"><?php echo $e($item['municipality']); ?></span>
                                <time datetime="<?php echo $e($item['date']); ?>"><?php echo $e(HTMLHelper::_('date', $item['date'] . ' 12:00:00', Text::_('DATE_FORMAT_LC3'), false)); ?></time>
                            </span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($params->get('show_cta', 1)) : ?>
        <footer class="op-upcoming-footer"><a href="https://opera.plus/atlas/in-scena"><?php echo $e($cta); ?> <span aria-hidden="true">→</span></a></footer>
    <?php endif; ?>
</section>
