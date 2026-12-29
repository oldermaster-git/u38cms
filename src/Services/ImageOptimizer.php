<?php

declare(strict_types=1);

/**
 * Сервис ресайза, сжатия, создания миниатюр и WebP-копий изображений через PHP GD
 * Файл: src/Services/ImageOptimizer.php
 */

namespace App\Services;

use GdImage;

final class ImageOptimizer
{
    private const MAX_WIDTH = 1920;
    private const MAX_HEIGHT = 1920;
    private const THUMB_WIDTH = 400;
    private const QUALITY_JPEG = 85;
    private const QUALITY_WEBP = 82;
    private const PNG_COMPRESSION = 6;

    /**
     * Оптимизирует загруженный файл, создаёт миниатюру и WebP-версию.
     * Если $replaceOriginal = true, исходный JPG/PNG заменяется на WebP без дублей.
     *
     * @return array{url: string, thumb_url: ?string, webp_url: ?string, width: int, height: int, filename: string}
     */
    public function process(string $targetDir, string $filename, string $mime, string $subDir, bool $replaceOriginal = false): array
    {
        $baseUrl = '/uploads/' . $subDir . '/' . $filename;
        $fullPath = $targetDir . '/' . $filename;

        if (!extension_loaded('gd') || ($mime === 'image/gif' && $this->isAnimatedGif($fullPath))) {
            $sz = @getimagesize($fullPath) ?: [0, 0];
            return [
                'url'       => $baseUrl,
                'thumb_url' => null,
                'webp_url'  => null,
                'width'     => (int)$sz[0],
                'height'    => (int)$sz[1],
                'filename'  => $filename,
            ];
        }

        $source = $this->createImage($fullPath, $mime);
        if (!$source instanceof GdImage) {
            $sz = @getimagesize($fullPath) ?: [0, 0];
            return [
                'url'       => $baseUrl,
                'thumb_url' => null,
                'webp_url'  => null,
                'width'     => (int)$sz[0],
                'height'    => (int)$sz[1],
                'filename'  => $filename,
            ];
        }

        $origW = imagesx($source);
        $origH = imagesy($source);

        // 1. Ресайз основного изображения
        $mainImage = $this->resizeIfNeeded($source, $origW, $origH, self::MAX_WIDTH, self::MAX_HEIGHT);
        $finalW = imagesx($mainImage);
        $finalH = imagesy($mainImage);

        $info = pathinfo($filename);
        $name = $info['filename'];
        $ext = strtolower($info['extension'] ?? 'jpg');

        $canWebp = function_exists('imagewebp') && in_array($mime, ['image/jpeg', 'image/png'], true);
        $webpUrl = null;
        $finalFilename = $filename;
        $thumbExt = $ext;
        $thumbMime = $mime;

        if ($replaceOriginal && $canWebp) {
            // Полная замена JPG/PNG на WebP
            $webpName = $name . '.webp';
            $webpPath = $targetDir . '/' . $webpName;
            if ($this->saveImage($mainImage, $webpPath, 'image/webp')) {
                if ($fullPath !== $webpPath && is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $finalFilename = $webpName;
                $baseUrl = '/uploads/' . $subDir . '/' . $webpName;
                $webpUrl = $baseUrl;
                $thumbExt = 'webp';
                $thumbMime = 'image/webp';
            } else {
                $this->saveImage($mainImage, $fullPath, $mime);
            }
        } else {
            // Стандартный режим: сохраняем оригинал + WebP-копию рядом
            $this->saveImage($mainImage, $fullPath, $mime);
            if ($canWebp) {
                $webpName = $name . '.webp';
                if ($this->saveImage($mainImage, $targetDir . '/' . $webpName, 'image/webp')) {
                    $webpUrl = '/uploads/' . $subDir . '/' . $webpName;
                }
            } elseif ($mime === 'image/webp') {
                $webpUrl = $baseUrl;
            }
        }

        // 2. Генерация миниатюры для списков и медиаменеджера
        $thumbUrl = null;
        if ($origW > self::THUMB_WIDTH) {
            $thumbImage = $this->resizeIfNeeded($mainImage, $finalW, $finalH, self::THUMB_WIDTH, self::THUMB_WIDTH);
            $thumbName = $name . '-thumb.' . $thumbExt;
            if ($this->saveImage($thumbImage, $targetDir . '/' . $thumbName, $thumbMime)) {
                $thumbUrl = '/uploads/' . $subDir . '/' . $thumbName;
            }
            if ($thumbImage !== $mainImage) {
                imagedestroy($thumbImage);
            }
        }

        if ($mainImage !== $source) {
            imagedestroy($mainImage);
        }
        imagedestroy($source);

        return [
            'url'       => $baseUrl,
            'thumb_url' => $thumbUrl,
            'webp_url'  => $webpUrl,
            'width'     => $finalW,
            'height'    => $finalH,
            'filename'  => $finalFilename,
        ];
    }

    private function createImage(string $path, string $mime): ?GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/gif'  => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default      => false,
        };

        if (!$img instanceof GdImage) {
            return null;
        }

        if (in_array($mime, ['image/png', 'image/webp', 'image/gif'], true)) {
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
        }

        return $img;
    }

    private function resizeIfNeeded(GdImage $source, int $srcW, int $srcH, int $maxW, int $maxH): GdImage
    {
        if ($srcW <= $maxW && $srcH <= $maxH) {
            return $source;
        }

        $ratio = min($maxW / $srcW, $maxH / $srcH);
        $newW = max(1, (int)round($srcW * $ratio));
        $newH = max(1, (int)round($srcH * $ratio));

        $canvas = imagecreatetruecolor($newW, $newH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

        return $canvas;
    }

    private function saveImage(GdImage $image, string $path, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => imagejpeg($image, $path, self::QUALITY_JPEG),
            'image/png'  => imagepng($image, $path, self::PNG_COMPRESSION),
            'image/gif'  => imagegif($image, $path),
            'image/webp' => function_exists('imagewebp') && imagewebp($image, $path, self::QUALITY_WEBP),
            default      => false,
        };
    }

    private function isAnimatedGif(string $path): bool
    {
        $content = @file_get_contents($path, false, null, 0, 1024 * 100);
        if ($content === false) {
            return false;
        }
        return preg_match_all('#\x00\x21\xF9\x04.{4}\x00(\x2C|\x21)#s', $content) > 1;
    }

    public function optimizeExisting(string $uploadsDir): int
    {
        if (!extension_loaded('gd') || !is_dir($uploadsDir)) {
            return 0;
        }

        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($uploadsDir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }

            $filename = $fileInfo->getFilename();
            if (str_contains($filename, '-thumb.')) {
                continue;
            }

            $ext = strtolower($fileInfo->getExtension());
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png'         => 'image/png',
                'gif'         => 'image/gif',
                'webp'        => 'image/webp',
                default       => null,
            };

            if ($mime === null) {
                continue;
            }

            $dir = $fileInfo->getPath();
            $base = pathinfo($filename, PATHINFO_FILENAME);
            $hasThumb = is_file($dir . '/' . $base . '-thumb.' . $ext);
            $hasWebp = $ext === 'webp' || $ext === 'gif' || is_file($dir . '/' . $base . '.webp');

            if ($hasThumb && $hasWebp) {
                continue;
            }

            $relSubDir = trim(str_replace('\\', '/', substr($dir, strlen($uploadsDir))), '/');
            $this->process($dir, $filename, $mime, $relSubDir);
            $count++;
        }

        return $count;
    }
}