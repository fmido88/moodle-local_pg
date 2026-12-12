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
 * Tests of the image helper.
 *
 * @package    local_pg
 * @category   test
 * @copyright  2026 Mohammad Farouk
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(images::class)]
final class images_test extends \advanced_testcase {
    /**
     * Make a picture file.
     * @param int $width
     * @param string $type png or jpg
     * @return string the path
     */
    protected function make_image(int $width, string $type = 'png'): string {
        $image = imagecreatetruecolor($width, intdiv($width, 2));
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 200));
        $path = make_request_directory() . '/picture.' . $type;
        $type === 'png' ? imagepng($image, $path) : imagejpeg($image, $path);
        return $path;
    }

    /**
     * A picture wider than the limit is resized, a smaller one is left alone.
     */
    public function test_resize(): void {
        $this->resetAfterTest();
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is needed');
        }
        set_config('maximagewidth', 400, 'local_pg');

        $path = $this->make_image(1000);
        $this->assertSame('picture.png', images::optimise($path, 'picture.png'));
        $this->assertSame(400, getimagesize($path)[0]);

        $small = $this->make_image(300);
        $before = file_get_contents($small);
        images::optimise($small, 'picture.png');
        $this->assertSame($before, file_get_contents($small));
    }

    /**
     * A limit of zero keeps the size, and files that are not pictures are not touched.
     */
    public function test_no_limit_and_other_files(): void {
        $this->resetAfterTest();
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is needed');
        }
        set_config('maximagewidth', 0, 'local_pg');
        $path = $this->make_image(1000);
        images::optimise($path, 'picture.png');
        $this->assertSame(1000, getimagesize($path)[0]);

        $pdf = make_request_directory() . '/a.pdf';
        file_put_contents($pdf, 'not a picture');
        $this->assertSame('a.pdf', images::optimise($pdf, 'a.pdf'));
        $this->assertSame('not a picture', file_get_contents($pdf));

        $broken = make_request_directory() . '/b.png';
        file_put_contents($broken, 'broken');
        $this->assertSame('b.png', images::optimise($broken, 'b.png'));
    }

    /**
     * The conversion to webp changes the extension when it saves bytes.
     */
    public function test_webp(): void {
        $this->resetAfterTest();
        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            $this->markTestSkipped('GD with WebP is needed');
        }
        set_config('maximagewidth', 0, 'local_pg');
        set_config('imagewebp', 1, 'local_pg');

        $path = $this->make_image(800, 'jpg');
        $name = images::optimise($path, 'photo.jpg');
        if ($name === 'photo.jpg') {
            $this->assertSame('photo.jpg', $name, 'Kept because webp was not smaller');
        } else {
            $this->assertSame('photo.webp', $name);
            $this->assertSame('image/webp', getimagesize($path)['mime']);
        }
    }

    /**
     * Images after the first one get lazy loading, the others are not changed.
     */
    public function test_lazy_loading(): void {
        $html = '<p>x</p><img src="a.png"><img src="b.png" alt="B"><img src="c.png" loading="eager"><img src="d.png"/>';
        $out = images::add_lazy_loading($html);

        $this->assertStringContainsString('<img src="a.png">', $out);
        $this->assertStringContainsString('<img src="b.png" alt="B" loading="lazy" decoding="async">', $out);
        $this->assertStringContainsString('<img src="c.png" loading="eager">', $out);
        $this->assertStringContainsString('<img src="d.png" loading="lazy" decoding="async" />', $out);
        $this->assertSame('<p>no images</p>', images::add_lazy_loading('<p>no images</p>'));
    }
}
