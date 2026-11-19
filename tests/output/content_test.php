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

namespace format_letstudy\output;

use format_letstudy\local\options;

/**
 * Unit tests for the course content output of the Letstudy format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_letstudy\output\courseformat\content
 */
#[\PHPUnit\Framework\Attributes\CoversClass(courseformat\content::class)]
final class content_test extends \advanced_testcase {
    /**
     * Load the completion library.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Creates a course with activities in two sections and a student.
     *
     * @param array $options course options
     * @return array [course, student]
     */
    protected function create_course(array $options = []): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(array_merge([
            'format' => 'letstudy',
            'numsections' => 3,
            'enablecompletion' => 1,
        ], $options));
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 2, 'completion' => COMPLETION_TRACKING_MANUAL]);
        return [$course, $student];
    }

    /**
     * Exports and renders the course page for the current user.
     *
     * @param \stdClass $course
     * @return array [template data, html]
     */
    protected function render_course(\stdClass $course): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        $PAGE->set_course(get_course($course->id));
        $PAGE->set_pagelayout('course');

        $format = course_get_format($course->id);
        $renderer = $PAGE->get_renderer('format_letstudy');
        $outputclass = $format->get_output_classname('content');
        $data = (new $outputclass($format))->export_for_template($renderer);
        $html = $renderer->render(new $outputclass($format));
        return [$data, $html];
    }

    /**
     * Returns the exported data of a section by number.
     *
     * @param \stdClass $data
     * @param int $num
     * @return \stdClass
     */
    protected function section_data(\stdClass $data, int $num): \stdClass {
        foreach ($data->sections as $section) {
            if ((int)$section->num === $num) {
                return $section;
            }
        }
        $this->fail("Section $num not exported");
    }

    /**
     * Every layout renders for a student.
     */
    public function test_all_layouts_render(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course();
        $this->setUser($student);

        foreach (options::LAYOUTS as $layout) {
            course_get_format($course->id)->update_course_format_options(['sectionlayout' => $layout]);
            [$data, $html] = $this->render_course($course);
            $this->assertSame($layout, $data->sectionlayout);
            $this->assertTrue($data->{'islayout' . $layout});
            $this->assertCount(3, $data->sections);
            $this->assertStringContainsString('format-letstudy--' . $layout, $html);
            $this->assertStringContainsString('data-progress=', $html);
            $this->assertStringNotContainsString('{{', $html, "Unrendered mustache tag in layout $layout");
        }
    }

    /**
     * A restricted section is not a link and explains why.
     */
    public function test_restricted_section_is_locked(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('enableavailability', 1);
        [$course, $student] = $this->create_course();
        $section = get_fast_modinfo($course)->get_section_info(2);
        $availability = \core_availability\tree::get_root_json(
            [\availability_date\condition::get_json('>=', time() + WEEKSECS)],
            \core_availability\tree::OP_AND,
            true
        );
        $DB->set_field('course_sections', 'availability', json_encode($availability), ['id' => $section->id]);
        rebuild_course_cache($course->id, true);

        $this->setUser($student);
        [$data, $html] = $this->render_course($course);
        $locked = $this->section_data($data, 2);
        $this->assertTrue($locked->islocked);
        $this->assertTrue($locked->hasrestrictions);
        $this->assertSame('', $locked->sectionurl);
        $this->assertNotSame('', $locked->availabilitytext);
        $this->assertFalse($this->section_data($data, 1)->islocked);
        $this->assertStringNotContainsString('section.php?id=' . $section->id . '"', $html);
        $this->assertStringContainsString('format-letstudy__section--locked', $html);

        // Teachers can enter the section and see that it is restricted.
        $this->setAdminUser();
        [$data] = $this->render_course($course);
        $teacherview = $this->section_data($data, 2);
        $this->assertFalse($teacherview->islocked);
        $this->assertTrue($teacherview->hasrestrictions);
        $this->assertNotSame('', $teacherview->sectionurl);
    }

    /**
     * The highlighted section is marked as current.
     */
    public function test_current_section(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course();
        \format_letstudy::set_marker($course->id, 3);

        $this->setUser($student);
        [$data, $html] = $this->render_course($course);
        $this->assertTrue($this->section_data($data, 3)->iscurrent);
        $this->assertFalse($this->section_data($data, 1)->iscurrent);
        $this->assertStringContainsString('format-letstudy__section--current', $html);
    }

    /**
     * Values stored by older versions without validation cannot inject CSS.
     */
    public function test_stored_values_are_cleaned_on_output(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $student] = $this->create_course();
        $section = get_fast_modinfo($course)->get_section_info(1);

        // Write the values directly, as older versions could store them.
        $values = [
            0 => ['brandcolor' => 'red;background:url(https://evil.example/x)'],
            $section->id => [
                'sectioncolor' => '#fff;color:red',
                'sectionimage' => "https://example.com/a.jpg');x:url('y",
                'sectionicon' => 'fa-book" onclick="x',
            ],
        ];
        foreach ($values as $sectionid => $options) {
            foreach ($options as $name => $value) {
                $params = ['courseid' => $course->id, 'format' => 'letstudy', 'sectionid' => $sectionid, 'name' => $name];
                $DB->delete_records('course_format_options', $params);
                $DB->insert_record('course_format_options', (object)($params + ['value' => $value]));
            }
        }
        rebuild_course_cache($course->id, true);
        \core_courseformat\base::reset_course_cache($course->id);

        $this->setUser($student);
        [$data, $html] = $this->render_course($course);
        $this->assertSame(options::BRAND_COLOR, $data->brandcolor);
        $section1 = $this->section_data($data, 1);
        $this->assertSame('', $section1->sectioncolor);
        $this->assertStringNotContainsString("'", $section1->sectionimage);
        $this->assertStringNotContainsString('"', $section1->sectionicon);
        $this->assertStringNotContainsString('evil.example', $html);
    }

    /**
     * The focus section, stars and course summary of the dashboard and game layouts.
     */
    public function test_focus_stars_and_summary(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course();
        $modinfo = get_fast_modinfo($course, $student->id);
        $section1cm = $modinfo->get_cm($modinfo->get_sections()[1][0]);
        (new \completion_info($course))->update_state($section1cm, COMPLETION_COMPLETE, $student->id);
        course_get_format($course->id)->update_course_format_options(['sectionlayout' => 'levels']);

        $this->setUser($student);
        [$data, $html] = $this->render_course($course);
        $section1 = $this->section_data($data, 1);
        $section2 = $this->section_data($data, 2);
        $this->assertSame(3, $section1->stars);
        $this->assertSame(0, $section2->stars);
        // Section 1 is complete, so the student continues with section 2.
        $this->assertFalse($section1->isfocus);
        $this->assertTrue($section2->isfocus);
        $this->assertSame(1, $data->coursesummary->sectionsdone);
        $this->assertSame(2, $data->coursesummary->sectionstotal);
        $this->assertSame(3, $data->coursesummary->starsearned);
        $this->assertSame(6, $data->coursesummary->starstotal);
        $this->assertTrue($data->coursesummary->hasnext);
        $this->assertStringContainsString('format-letstudy__section--focus', $html);
    }

    /**
     * Teachers are not tracked, so they see no progress indicators.
     */
    public function test_teacher_sees_no_progress(): void {
        $this->resetAfterTest();
        [$course] = $this->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $this->setUser($teacher);
        [$data, $html] = $this->render_course($course);
        $this->assertFalse($data->istracked);
        $this->assertFalse($data->showprogress);
        $this->assertStringNotContainsString('format-letstudy__progress-circular', $html);
        $this->assertStringNotContainsString('data-progress=', $html);
    }

    /**
     * The weekly planner counts the weeks from the course start date.
     */
    public function test_planner_weeks(): void {
        $this->resetAfterTest();
        $start = usergetmidnight(time() - 8 * DAYSECS);
        [$course, $student] = $this->create_course(['startdate' => $start]);
        course_get_format($course->id)->update_course_format_options(['sectionlayout' => 'planner']);

        $this->setUser($student);
        [$data] = $this->render_course($course);
        $week1 = $this->section_data($data, 1);
        $week2 = $this->section_data($data, 2);
        $this->assertTrue($week1->hasdates);
        $this->assertTrue($week1->ispastweek);
        $this->assertTrue($week2->iscurrentweek);
        $this->assertFalse($this->section_data($data, 3)->iscurrentweek);
        $this->assertSame(userdate($start + WEEKSECS, '%d'), $week2->weekday);
    }

    /**
     * The mind map places the sections around the centre, inside the map.
     */
    public function test_mindmap_positions(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course(['numsections' => 12]);
        course_get_format($course->id)->update_course_format_options(['sectionlayout' => 'mindmap']);

        $this->setUser($student);
        [$data] = $this->render_course($course);
        $this->assertCount(12, $data->sections);
        $positions = [];
        foreach ($data->sections as $section) {
            $this->assertGreaterThanOrEqual(10, $section->mapx);
            $this->assertLessThanOrEqual(90, $section->mapx);
            $this->assertGreaterThanOrEqual(8, $section->mapy);
            $this->assertLessThanOrEqual(92, $section->mapy);
            $positions[] = $section->mapx . ',' . $section->mapy;
        }
        $this->assertCount(12, array_unique($positions));
        // With 12 sections, 4 go on the inner ring and section 5 starts the outer ring, at the top.
        $this->assertEqualsWithDelta(50, $this->section_data($data, 5)->mapx, 0.01);
        $this->assertEqualsWithDelta(10, $this->section_data($data, 5)->mapy, 0.01);
    }

    /**
     * The section progress uses the completion of the user.
     */
    public function test_progress_data(): void {
        $this->resetAfterTest();
        [$course, $student] = $this->create_course();
        $modinfo = get_fast_modinfo($course, $student->id);
        $cm = $modinfo->get_cm($modinfo->get_sections()[1][0]);
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $student->id);

        $this->setUser($student);
        [$data] = $this->render_course($course);
        $section1 = $this->section_data($data, 1);
        $this->assertSame(100, $section1->progress_percentage);
        $this->assertTrue($section1->progress_complete);
        $this->assertSame(0, $this->section_data($data, 2)->progress_percentage);
        $states = json_decode($data->progressjson, true);
        $this->assertSame(['s' => 1, 'c' => 1], $states[$cm->id]);
    }

    /**
     * The course editor always gets valid JavaScript arguments.
     *
     * Moodle 4.5.0 to 4.5.6 and 5.0.0 to 5.0.2 export sectionreturn as NULL on the course page,
     * and Moodle 4.5 needs the id of the page element instead of a selector.
     */
    public function test_editor_init_arguments(): void {
        global $CFG, $PAGE, $USER;
        $this->resetAfterTest();

        $this->assertSame('null', courseformat\content::js_argument(null));
        $this->assertSame('null', courseformat\content::js_argument(''));
        $this->assertSame(0, courseformat\content::js_argument(0));
        $this->assertSame(2, courseformat\content::js_argument(2));

        // The page element: an id in Moodle 4.5, a CSS selector from 5.0.
        $target = courseformat\content::editor_target();
        $this->assertSame($CFG->branch >= 500 ? '#page' : 'page', $target);

        [$course] = $this->create_course();
        $this->setAdminUser();
        $USER->editing = 1;

        // Course page in editing mode.
        [$data] = $this->render_course($course);
        $this->assertSame('null', $data->sectionreturn);
        $this->assertStringContainsString("component.init('$target', {}, null, null)", $PAGE->requires->get_end_code());

        // Section page.
        $section = get_fast_modinfo($course)->get_section_info(2);
        $PAGE = new \moodle_page();
        $PAGE->set_url(new \moodle_url('/course/section.php', ['id' => $section->id]));
        $PAGE->set_course(get_course($course->id));
        $PAGE->set_pagelayout('course');
        $format = course_get_format($course->id);
        $format->set_sectionid($section->id);
        $renderer = $PAGE->get_renderer('format_letstudy');
        $outputclass = $format->get_output_classname('content');
        $data = (new $outputclass($format))->export_for_template($renderer);
        $this->assertSame(2, $data->sectionreturn);
        $renderer->render(new $outputclass($format));
        $this->assertStringContainsString(
            "component.init('$target', {}, 2, {$section->id})",
            $PAGE->requires->get_end_code()
        );
    }
}
