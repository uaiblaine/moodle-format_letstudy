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

/**
 * Upgrade helpers for the Letstudy course format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Cleans the colours, icons and image URLs stored by versions older than 2.2.0, which saved them without validation.
 *
 * Invalid course colours get the built-in defaults; invalid section values are cleaned or emptied.
 * Self-contained on purpose: upgrade steps must not depend on classes that can change later.
 *
 * @return int number of values changed
 */
function format_letstudy_clean_stored_options(): int {
    global $DB;

    $iscolor = fn(string $value): bool => (bool)preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value));
    $changed = 0;
    [$insql, $params] = $DB->get_in_or_equal(['brandcolor', 'secondarycolor', 'sectioncolor', 'sectionicon', 'sectionimage']);
    $records = $DB->get_recordset_select(
        'course_format_options',
        "format = 'letstudy' AND name $insql",
        $params,
        'id',
        'id, name, value'
    );
    foreach ($records as $record) {
        $value = (string)$record->value;
        switch ($record->name) {
            case 'brandcolor':
                $clean = $iscolor($value) ? trim($value) : '#1E88E5';
                break;
            case 'secondarycolor':
                $clean = $iscolor($value) ? trim($value) : '#FF6D00';
                break;
            case 'sectioncolor':
                $clean = $iscolor($value) ? trim($value) : '';
                break;
            case 'sectionicon':
                $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 _-]/', '', strtolower($value))));
                break;
            default:
                // Section image URL: only http(s) URLs without characters that could leave a CSS url() value.
                $clean = trim($value);
                if ($clean !== '' && (!preg_match('#^https?://#i', $clean) || preg_match('/[\'"()\\\\\s<>]/', $clean))) {
                    $clean = '';
                }
        }
        if ($clean !== $value) {
            $DB->set_field('course_format_options', 'value', $clean, ['id' => $record->id]);
            $changed++;
        }
    }
    $records->close();
    return $changed;
}
