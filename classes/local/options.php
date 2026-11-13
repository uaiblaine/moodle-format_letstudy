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
 * Allowed values, site defaults and input cleaning for the Letstudy format options.
 *
 * Every value that ends up inside a class or style attribute goes through one of the
 * clean_* methods, both when it is saved and when it is rendered, so that values stored
 * by older versions or written directly to the database cannot inject CSS.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class options {
    /** @var string[] Available section layouts, in display order. */
    public const LAYOUTS = [
        'cards', 'tabs', 'list', 'timeline', 'path', 'kanban', 'metro', 'map', 'bookshelf', 'polaroid',
        'accordion', 'stepper', 'dashboard', 'planner', 'masonry', 'mindmap', 'tree', 'levels', 'space',
    ];

    /** @var string[] Available entrance animations. */
    public const ANIMATIONS = ['fade', 'slide', 'zoom', 'bounce'];

    /** @var string[] Available progress indicator styles. */
    public const PROGRESS_STYLES = ['circular', 'linear'];

    /** @var int[] Allowed number of columns for the Cards layout. */
    public const COLUMNS = [2, 3, 4];

    /** @var string Built-in brand colour. */
    public const BRAND_COLOR = '#1E88E5';

    /** @var string Built-in secondary colour. */
    public const SECONDARY_COLOR = '#FF6D00';

    /**
     * Returns the layout names, keyed by layout, for select menus.
     *
     * @return \lang_string[]
     */
    public static function layout_menu(): array {
        $menu = [];
        foreach (self::LAYOUTS as $layout) {
            $menu[$layout] = new \lang_string('layout' . $layout, 'format_letstudy');
        }
        return $menu;
    }

    /**
     * Returns the animation names, keyed by animation, for select menus.
     *
     * @return \lang_string[]
     */
    public static function animation_menu(): array {
        $menu = [];
        foreach (self::ANIMATIONS as $animation) {
            $menu[$animation] = new \lang_string('anim' . $animation, 'format_letstudy');
        }
        return $menu;
    }

    /**
     * Returns the progress style names, keyed by style, for select menus.
     *
     * @return \lang_string[]
     */
    public static function progress_style_menu(): array {
        $menu = [];
        foreach (self::PROGRESS_STYLES as $style) {
            $menu[$style] = new \lang_string('progress' . $style, 'format_letstudy');
        }
        return $menu;
    }

    /**
     * Returns the defaults for new courses, as configured by the site administrator.
     *
     * Invalid or missing settings fall back to the built-in defaults.
     *
     * @return array option name => default value
     */
    public static function site_defaults(): array {
        $config = get_config('format_letstudy');
        return [
            'sectionlayout' => self::clean_choice($config->defaultlayout ?? '', self::LAYOUTS),
            'cardcolumns' => self::clean_columns($config->defaultcolumns ?? 3),
            'showprogress' => self::clean_flag($config->defaultprogress ?? 1, 1),
            'progressstyle' => self::clean_choice($config->defaultprogressstyle ?? '', self::PROGRESS_STYLES),
            'brandcolor' => self::clean_color($config->defaultbrandcolor ?? '') ?: self::BRAND_COLOR,
            'secondarycolor' => self::clean_color($config->defaultsecondarycolor ?? '') ?: self::SECONDARY_COLOR,
            'enableanimations' => self::clean_flag($config->defaultanimations ?? 1, 1),
            'animationstyle' => self::clean_choice($config->defaultanimstyle ?? '', self::ANIMATIONS),
        ];
    }

    /**
     * Returns the value when it is one of the allowed choices, otherwise the first choice.
     *
     * @param mixed $value
     * @param string[] $choices
     * @return string
     */
    public static function clean_choice($value, array $choices): string {
        return in_array((string)$value, $choices, true) ? (string)$value : reset($choices);
    }

    /**
     * Returns a valid number of card columns.
     *
     * @param mixed $value
     * @return int
     */
    public static function clean_columns($value): int {
        $value = (int)$value;
        return in_array($value, self::COLUMNS, true) ? $value : 3;
    }

    /**
     * Returns 1 or 0 for a yes/no option.
     *
     * @param mixed $value
     * @param int $default used when the value is empty and not zero
     * @return int
     */
    public static function clean_flag($value, int $default): int {
        if ($value === '' || $value === null) {
            return $default;
        }
        return empty($value) ? 0 : 1;
    }

    /**
     * Returns a HEX colour (#RGB or #RRGGBB) or an empty string when the value is not one.
     *
     * @param mixed $value
     * @return string
     */
    public static function clean_color($value): string {
        $value = trim((string)$value);
        if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $value)) {
            return $value;
        }
        return '';
    }

    /**
     * Returns a http(s) URL that is safe to place inside CSS url('') and HTML attributes.
     *
     * Characters that could close the CSS string or the url() function are percent-encoded.
     *
     * @param mixed $value
     * @return string the URL, or an empty string when the value is not a valid http(s) URL
     */
    public static function clean_image_url($value): string {
        $value = trim((string)$value);
        if ($value === '' || !preg_match('#^https?://#i', $value)) {
            return '';
        }
        $value = clean_param($value, PARAM_URL);
        if ($value === '') {
            return '';
        }
        return self::escape_css_url($value);
    }

    /**
     * Percent-encodes the characters that could close a CSS url('') value.
     *
     * @param string $url
     * @return string
     */
    public static function escape_css_url(string $url): string {
        return strtr($url, [
            "'" => '%27',
            '"' => '%22',
            '(' => '%28',
            ')' => '%29',
            '\\' => '%5C',
            ' ' => '%20',
        ]);
    }

    /**
     * Returns the icon CSS classes with only letters, digits, hyphens and single spaces.
     *
     * @param mixed $value for example "fa-book" or "fa-solid fa-book"
     * @return string
     */
    public static function clean_icon($value): string {
        $value = strtolower(trim((string)$value));
        $value = preg_replace('/[^a-z0-9 _-]/', '', $value);
        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
