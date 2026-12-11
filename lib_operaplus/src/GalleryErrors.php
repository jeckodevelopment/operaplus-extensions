<?php
declare(strict_types=1);

namespace OperaPlus\Gallery;

defined('_JEXEC') or die;

final class Errors
{
    private const CONVERSION = [
        'unknown', 'conversion-error', 'gd-webp', 'input-size', 'unsupported-format',
        'invalid-image', 'dimensions', 'animated-png', 'animated-webp', 'memory',
        'exif', 'encoder', 'not-smaller',
    ];
    private const MEDIA = ['image_extensions', 'restrict_uploads_extensions',
        'local-images', 'upload_mime', 'extension', 'image-mime'];

    public static function conversionReason(string $message): ?string
    {
        if (!preg_match('/^(?:Image|Thumbnail) conversion failed: ([a-z-]+)$/D', $message, $matches)) {
            return null;
        }
        return in_array($matches[1], self::CONVERSION, true) ? $matches[1] : null;
    }

    public static function allowedDetail(string $message, string $media, string $conversion): bool
    {
        foreach ([[$media, self::MEDIA], [$conversion, self::CONVERSION]] as [$label, $codes]) {
            foreach ($codes as $code) {
                if ($message === $label . ' (' . $code . ')') {
                    return true;
                }
            }
        }
        return false;
    }
}
