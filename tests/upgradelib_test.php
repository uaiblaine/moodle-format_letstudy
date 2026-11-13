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
 * Unit tests for the upgrade helpers.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::format_letstudy_clean_stored_options
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('format_letstudy_clean_stored_options')]
final class upgradelib_test extends \advanced_testcase {
    /**
     * Load the upgrade library.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/format/letstudy/db/upgradelib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Values stored without validation by older versions are cleaned; valid values stay.
     */
    public function test_clean_stored_options(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $other = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $section1 = get_fast_modinfo($course)->get_section_info(1);
        $section2 = get_fast_modinfo($course)->get_section_info(2);

        $set = function (int $courseid, string $format, int $sectionid, string $name, string $value) use ($DB): int {
            $params = ['courseid' => $courseid, 'format' => $format, 'sectionid' => $sectionid, 'name' => $name];
            $DB->delete_records('course_format_options', $params);
            return $DB->insert_record('course_format_options', (object)($params + ['value' => $value]));
        };
        $ids = [
            'brand' => $set($course->id, 'letstudy', 0, 'brandcolor', 'red;background:url(https://evil.example/x)'),
            'secondary' => $set($course->id, 'letstudy', 0, 'secondarycolor', '#00FF00'),
            'color' => $set($course->id, 'letstudy', $section1->id, 'sectioncolor', '#fff;color:red'),
            'icon' => $set($course->id, 'letstudy', $section1->id, 'sectionicon', 'fa-x"><img src=x onerror=alert(1)>'),
            'image' => $set($course->id, 'letstudy', $section1->id, 'sectionimage', "https://example.com/a.jpg');x:url('y"),
            'goodicon' => $set($course->id, 'letstudy', $section2->id, 'sectionicon', 'fa-book'),
            'goodimage' => $set($course->id, 'letstudy', $section2->id, 'sectionimage', 'https://example.com/card.jpg'),
            'othercourse' => $set($other->id, 'topics', 0, 'brandcolor', 'not-ours'),
        ];

        $this->assertSame(4, format_letstudy_clean_stored_options());

        $value = fn(string $key): string => (string)$DB->get_field('course_format_options', 'value', ['id' => $ids[$key]]);
        $this->assertSame('#1E88E5', $value('brand'));
        $this->assertSame('#00FF00', $value('secondary'));
        $this->assertSame('', $value('color'));
        $this->assertSame('fa-ximg srcx onerroralert1', $value('icon'));
        $this->assertSame('', $value('image'));
        $this->assertSame('fa-book', $value('goodicon'));
        $this->assertSame('https://example.com/card.jpg', $value('goodimage'));
        $this->assertSame('not-ours', $value('othercourse'));

        // A second run has nothing left to clean.
        $this->assertSame(0, format_letstudy_clean_stored_options());
    }
}
