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

namespace format_letstudy;

/**
 * Backup and restore tests for the Letstudy course format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_format_letstudy_plugin
 * @covers     \restore_format_letstudy_plugin
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_format_letstudy_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_format_letstudy_plugin::class)]
final class backup_test extends \advanced_testcase {
    /**
     * Load the backup libraries.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        parent::setUpBeforeClass();
    }

    /**
     * Backs up a course and restores it into a new course.
     *
     * @param \stdClass $course
     * @param int $mode backup::MODE_IMPORT or backup::MODE_GENERAL
     * @return int new course id
     */
    protected function backup_and_restore(\stdClass $course, int $mode): int {
        global $CFG, $USER;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        if ($mode === \backup::MODE_GENERAL) {
            // Extract the backup file, as a real restore from a .mbz would.
            $file = $bc->get_results()['backup_destination'];
            $file->extract_to_pathname(
                get_file_packer('application/vnd.moodle.backup'),
                make_backup_temp_directory($backupid)
            );
        }
        $bc->destroy();

        $newcourseid = \restore_dbops::create_new_course(
            $course->fullname . ' copy',
            $course->shortname . '_copy',
            $course->category
        );
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newcourseid;
    }

    /**
     * Data provider for the backup modes.
     *
     * @return array
     */
    public static function backup_mode_provider(): array {
        return [
            'import (duplicate)' => ['import'],
            'general (backup file)' => ['general'],
        ];
    }

    /**
     * Section options and uploaded section images survive backup and restore.
     *
     * @dataProvider backup_mode_provider
     * @param string $mode import or general (the backup classes are not loaded yet in the data provider)
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('backup_mode_provider')]
    public function test_section_image_is_restored(string $mode): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $format = course_get_format($course);
        $format->update_course_format_options(['sectionlayout' => 'polaroid', 'brandcolor' => '#112233']);
        $section = get_fast_modinfo($course)->get_section_info(2);
        $format->update_section_format_options(['id' => $section->id, 'sectionicon' => 'fa-rocket', 'sectioncolor' => '#abcdef']);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id,
            'component' => 'format_letstudy',
            'filearea' => 'sectionimage',
            'itemid' => $section->id,
            'filepath' => '/',
            'filename' => 'card.png',
        ], 'image content');

        $backupmode = ($mode === 'import') ? \backup::MODE_IMPORT : \backup::MODE_GENERAL;
        $newcourseid = $this->backup_and_restore($course, $backupmode);

        $newformat = course_get_format($newcourseid);
        $this->assertSame('letstudy', $newformat->get_format());
        $this->assertSame('polaroid', $newformat->get_format_options()['sectionlayout']);
        $this->assertSame('#112233', $newformat->get_format_options()['brandcolor']);

        $newsection = get_fast_modinfo($newcourseid)->get_section_info(2);
        $this->assertNotEquals($section->id, $newsection->id);
        $sectionoptions = $newformat->get_format_options($newsection);
        $this->assertSame('fa-rocket', $sectionoptions['sectionicon']);
        $this->assertSame('#abcdef', $sectionoptions['sectioncolor']);

        $files = get_file_storage()->get_area_files(
            \context_course::instance($newcourseid)->id,
            'format_letstudy',
            'sectionimage',
            $newsection->id,
            'id',
            false
        );
        $this->assertCount(1, $files);
        $file = reset($files);
        $this->assertSame('card.png', $file->get_filename());
        $this->assertSame('image content', $file->get_content());

        // Nothing is attached to the other section.
        $this->assertTrue(get_file_storage()->is_area_empty(
            \context_course::instance($newcourseid)->id,
            'format_letstudy',
            'sectionimage',
            get_fast_modinfo($newcourseid)->get_section_info(1)->id
        ));
        $this->assertEquals(1, $DB->count_records('files', ['component' => 'format_letstudy',
            'contextid' => \context_course::instance($newcourseid)->id, 'filename' => 'card.png']));
    }
}
