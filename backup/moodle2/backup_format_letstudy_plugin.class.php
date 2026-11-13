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
 * Specialised backup for the Letstudy course format.
 *
 * The section format options (icon, colour, image URL) are backed up by core. This class
 * adds the uploaded section images, which are stored in the course context with the
 * section id as item id.
 *
 * @package    format_letstudy
 * @category   backup
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Specialised backup for the Letstudy course format.
 *
 * @package    format_letstudy
 * @category   backup
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_format_letstudy_plugin extends backup_format_plugin {
    /**
     * Returns the section plugin structure, which annotates the uploaded section image.
     *
     * @return backup_plugin_element
     */
    protected function define_section_plugin_structure() {
        $plugin = $this->get_plugin_element(null, $this->get_format_condition(), 'letstudy');

        $pluginwrapper = new backup_nested_element($this->get_recommended_name(), ['id'], []);
        $plugin->add_child($pluginwrapper);

        $pluginwrapper->set_source_table('course_sections', ['id' => backup::VAR_SECTIONID]);
        $pluginwrapper->annotate_files('format_letstudy', 'sectionimage', 'id');

        return $plugin;
    }
}
