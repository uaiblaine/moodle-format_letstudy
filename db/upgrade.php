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
 * Upgrade scripts for the Letstudy course format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade script for format_letstudy.
 *
 * @param int $oldversion the version we are upgrading from
 * @return bool result
 */
function xmldb_format_letstudy_upgrade($oldversion) {
    global $CFG;
    require_once($CFG->dirroot . '/course/format/letstudy/db/upgradelib.php');

    // Automatically generated Moodle v5.0.0 release upgrade line.
    // Put any upgrade step following this.

    if ($oldversion < 2026111301) {
        // Clean the colours, icons and image URLs saved without validation by older versions.
        // Moodle purges all caches at the end of the upgrade, so the cleaned values are used right away.
        format_letstudy_clean_stored_options();
        upgrade_plugin_savepoint(true, 2026111301, 'format', 'letstudy');
    }

    return true;
}
