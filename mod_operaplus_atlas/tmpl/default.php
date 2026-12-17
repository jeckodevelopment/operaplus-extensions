<?php
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
$e = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="op-atlas-module">
<?php if (!$entities) : ?>
    <p class="op-atlas-empty"><?php echo Text::_('MOD_OPERAPLUS_ATLAS_EMPTY'); ?></p>
<?php endif; ?>
<?php foreach ($entities as $entity) :
    $typeLabel = match ($entity['type'] ?? null) {
        'opera' => 'MOD_OPERAPLUS_ATLAS_TYPE_OPERA',
        'composer' => 'MOD_OPERAPLUS_ATLAS_TYPE_COMPOSER',
        'production' => 'MOD_OPERAPLUS_ATLAS_TYPE_PRODUCTION',
        'theatre' => 'MOD_OPERAPLUS_ATLAS_TYPE_THEATRE',
        'festival' => 'MOD_OPERAPLUS_ATLAS_TYPE_FESTIVAL',
        default => 'MOD_OPERAPLUS_ATLAS',
    };
    $image = $entity['image'] ?? $entity['fallback_image'] ?? null;
    // The editorial artwork permission is limited to opera.plus.
    if (($image['usage_scope'] ?? null) === 'opera_plus' && strtolower(Uri::getInstance()->getHost()) !== 'opera.plus') {
        $image = $entity['fallback_image'] ?? null;
        if (($image['usage_scope'] ?? null) === 'opera_plus') { $image = null; }
    }
    $kind = $image['media_kind'] ?? null;
    $variant = $kind === 'work_cover' ? 'cover' : ($kind === 'venue_photo' ? 'venue' : 'portrait'); ?>
    <section class="op-atlas-entity<?php echo $image ? ' op-atlas-entity--' . $variant : ''; ?>">
        <div class="op-atlas-copy">
            <p class="op-atlas-kicker"><?php echo $e(Text::_($typeLabel)); ?></p>
            <h3 class="op-atlas-heading"><?php echo $e($entity['title']); ?></h3>
            <?php if ($entity['subtitle']) : ?><p class="op-atlas-subtitle"><?php echo $e($entity['subtitle']); ?></p><?php endif; ?>
        </div>
        <?php if ($image) : ?>
            <figure class="op-atlas-image"><img loading="lazy" decoding="async" src="<?php echo $e($image['url']); ?>" alt="<?php echo $e($image['alt']); ?>"></figure>
        <?php endif; ?>
        <?php if ($entity['url']) : ?><a class="op-atlas-link" href="<?php echo $e($entity['url']); ?>"><?php echo Text::_('MOD_OPERAPLUS_ATLAS_DISCOVER'); ?></a><?php endif; ?>
    </section>
<?php endforeach; ?>
</div>
