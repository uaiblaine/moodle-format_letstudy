<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace format_letstudy\local;

/**
 * Unit tests for the option values and input cleaning.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_letstudy\local\options
 */
#[\PHPUnit\Framework\Attributes\CoversClass(options::class)]
final class options_test extends \advanced_testcase {
    /**
     * Valid HEX colours are kept, anything else is rejected.
     */
    public function test_clean_color(): void {
        $this->assertSame('#1E88E5', options::clean_color('#1E88E5'));
        $this->assertSame('#abc', options::clean_color(' #abc '));
        $this->assertSame('', options::clean_color('red'));
        $this->assertSame('', options::clean_color('#12345'));
        $this->assertSame('', options::clean_color('#123456; background: url(https://example.com/x)'));
        $this->assertSame('', options::clean_color('#123456"><script>'));
        $this->assertSame('', options::clean_color(''));
    }

    /**
     * Image URLs must be http(s) and cannot close the CSS url() value.
     */
    public function test_clean_image_url(): void {
        $this->assertSame('https://example.com/image.jpg', options::clean_image_url('https://example.com/image.jpg'));
        $this->assertSame('', options::clean_image_url('javascript:alert(1)'));
        $this->assertSame('', options::clean_image_url('data:image/png;base64,AAAA'));
        $this->assertSame('', options::clean_image_url('/relative/path.jpg'));
        $this->assertSame('', options::clean_image_url(''));

        $cleaned = options::clean_image_url("https://example.com/a.jpg');background:url('https://evil.example/x");
        $this->assertStringNotContainsString("'", $cleaned);
        $this->assertStringNotContainsString('(', $cleaned);
        $this->assertStringNotContainsString(')', $cleaned);
    }

    /**
     * Icon classes keep only safe characters.
     */
    public function test_clean_icon(): void {
        $this->assertSame('fa-book', options::clean_icon('fa-book'));
        $this->assertSame('fa-solid fa-book', options::clean_icon('  fa-solid   fa-book '));
        $this->assertSame('fa-book onclickalert1', options::clean_icon('fa-book" onclick="alert(1)'));
    }

    /**
     * Choices, columns and flags fall back to valid values.
     */
    public function test_clean_choices(): void {
        $this->assertSame('kanban', options::clean_choice('kanban', options::LAYOUTS));
        $this->assertSame('cards', options::clean_choice('nonsense', options::LAYOUTS));
        $this->assertSame(4, options::clean_columns('4'));
        $this->assertSame(3, options::clean_columns(7));
        $this->assertSame(0, options::clean_flag('0', 1));
        $this->assertSame(1, options::clean_flag('', 1));
    }

    /**
     * The site defaults follow the admin settings and ignore invalid values.
     */
    public function test_site_defaults(): void {
        $this->resetAfterTest();

        $defaults = options::site_defaults();
        $this->assertSame('cards', $defaults['sectionlayout']);
        $this->assertSame(options::BRAND_COLOR, $defaults['brandcolor']);

        set_config('defaultlayout', 'timeline', 'format_letstudy');
        set_config('defaultcolumns', '2', 'format_letstudy');
        set_config('defaultbrandcolor', '#112233', 'format_letstudy');
        set_config('defaultsecondarycolor', 'not a colour', 'format_letstudy');
        set_config('defaultanimations', '0', 'format_letstudy');
        set_config('defaultanimstyle', 'zoom', 'format_letstudy');
        set_config('defaultprogress', '0', 'format_letstudy');
        set_config('defaultprogressstyle', 'linear', 'format_letstudy');

        $defaults = options::site_defaults();
        $this->assertSame('timeline', $defaults['sectionlayout']);
        $this->assertSame(2, $defaults['cardcolumns']);
        $this->assertSame('#112233', $defaults['brandcolor']);
        $this->assertSame(options::SECONDARY_COLOR, $defaults['secondarycolor']);
        $this->assertSame(0, $defaults['enableanimations']);
        $this->assertSame('zoom', $defaults['animationstyle']);
        $this->assertSame(0, $defaults['showprogress']);
        $this->assertSame('linear', $defaults['progressstyle']);
    }
}
