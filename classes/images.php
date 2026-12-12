<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_pg;

/**
 * Images of the pages: smaller uploads and lazy loading.
 *
 * Settings (all optional): local_pg/maximagewidth (pixels, 0 keeps the size), local_pg/imagewebp
 * (convert jpeg and png to webp when it is smaller) and local_pg/imagequality (1 to 100).
 *
 * @package    local_pg
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class images {
    /** @var int Default maximum width of an uploaded image. */
    public const DEFAULT_MAX_WIDTH = 1920;
    /** @var int Default quality of jpeg and webp images. */
    public const DEFAULT_QUALITY = 82;

    /**
     * Resize (and optionally convert to webp) an uploaded image, in place.
     *
     * Animated gifs, svg and anything that is not a jpeg, png or webp picture are left as they are.
     * The file is replaced only when the result is smaller than the original.
     *
     * @param string $path the uploaded file, changed when it is optimised
     * @param string $filename the name of the file
     * @return string the name of the file, with a new extension when converted
     */
    public static function optimise(string $path, string $filename): string {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) || !extension_loaded('gd')) {
            return $filename;
        }

        $maxwidth = (int)(get_config('local_pg', 'maximagewidth') ?? self::DEFAULT_MAX_WIDTH);
        $towebp = !empty(get_config('local_pg', 'imagewebp')) && function_exists('imagewebp');
        $quality = (int)(get_config('local_pg', 'imagequality') ?: self::DEFAULT_QUALITY);
        $quality = max(1, min(100, $quality));

        $info = @getimagesize($path);
        if (!$info) {
            return $filename;
        }
        [$width, $height] = $info;
        $needsresize = $maxwidth > 0 && $width > $maxwidth;
        $convert = $towebp && $extension !== 'webp';
        if (!$needsresize && !$convert) {
            return $filename;
        }

        $original = (string)file_get_contents($path);
        $image = @imagecreatefromstring($original);
        if (!$image) {
            return $filename;
        }
        if ($needsresize) {
            $scaled = imagescale($image, $maxwidth, -1, IMG_BICUBIC);
            if ($scaled) {
                $image = $scaled;
            }
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        if ($convert || $extension === 'webp') {
            imagewebp($image, null, $quality);
            $newextension = 'webp';
        } else if ($extension === 'png') {
            imagepng($image, null, 9);
            $newextension = 'png';
        } else {
            imagejpeg($image, null, $quality);
            $newextension = 'jpg';
        }
        $data = (string)ob_get_clean();

        // A resized picture is kept even if the encoder made more bytes, but a format change must save bytes.
        if ($data === '' || (!$needsresize && strlen($data) >= strlen($original))) {
            return $filename;
        }

        file_put_contents($path, $data);
        if ($newextension !== $extension && !($newextension === 'jpg' && $extension === 'jpeg')) {
            $filename = pathinfo($filename, PATHINFO_FILENAME) . '.' . $newextension;
        }
        return $filename;
    }

    /**
     * Make the images of a content load when they are about to be seen.
     *
     * The first image is left alone as it is usually the one shown at the top. An image that already
     * has a loading attribute is not changed.
     *
     * @param string $html
     * @return string
     */
    public static function add_lazy_loading(string $html): string {
        if (stripos($html, '<img') === false) {
            return $html;
        }
        $first = true;
        return preg_replace_callback('~<img\b[^>]*>~i', function (array $matches) use (&$first): string {
            $tag = $matches[0];
            if ($first) {
                $first = false;
                return $tag;
            }
            if (preg_match('~\sloading\s*=~i', $tag)) {
                return $tag;
            }
            $end = str_ends_with($tag, '/>') ? '/>' : '>';
            $body = rtrim(substr($tag, 0, -strlen($end)));
            return $body . ' loading="lazy" decoding="async"' . ($end === '/>' ? ' />' : '>');
        }, $html) ?? $html;
    }
}
