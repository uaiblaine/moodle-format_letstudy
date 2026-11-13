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
 * Unit tests for the section progress calculation.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_letstudy\local\progress
 */
#[\PHPUnit\Framework\Attributes\CoversClass(progress::class)]
final class progress_test extends \advanced_testcase {
    /**
     * Load the completion library.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Creates a course with a mix of activities in section 1.
     *
     * @return array [course, student, cms keyed by name]
     */
    protected function create_course_with_activities(): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'letstudy', 'numsections' => 2, 'enablecompletion' => 1]);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');

        $cms = [];
        $cms['manual'] = $generator->create_module('page', [
            'course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
        $cms['viewed'] = $generator->create_module('page', [
            'course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1,
        ]);
        $cms['assign'] = $generator->create_module('assign', [
            'course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionview' => 1, 'completionsubmit' => 1,
        ]);
        $cms['hidden'] = $generator->create_module('page', [
            'course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_MANUAL, 'visible' => 0,
        ]);
        $cms['untracked'] = $generator->create_module('label', [
            'course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_NONE,
        ]);
        $cms['other'] = $generator->create_module('page', [
            'course' => $course->id, 'section' => 2, 'completion' => COMPLETION_TRACKING_MANUAL,
        ]);
        return [$course, $student, $cms];
    }

    /**
     * Returns the cm_info of a generated activity for a user.
     *
     * @param \stdClass $course
     * @param \stdClass $module generated module
     * @param int $userid
     * @return \cm_info
     */
    protected function cm(\stdClass $course, \stdClass $module, int $userid): \cm_info {
        return get_fast_modinfo($course, $userid)->get_cm($module->cmid);
    }

    /**
     * Hidden activities are not counted and every kind of completion is.
     */
    public function test_section_progress(): void {
        $this->resetAfterTest();
        [$course, $student, $cms] = $this->create_course_with_activities();

        $progress = new progress(get_fast_modinfo($course, $student->id), $student->id);
        $this->assertSame(4, $progress->get_activity_count(1));
        $this->assertSame(['total' => 3, 'completed' => 0, 'percentage' => 0], $progress->get_section_progress(1));
        $this->assertSame(['total' => 1, 'completed' => 0, 'percentage' => 0], $progress->get_section_progress(2));

        $completion = new \completion_info($course);
        $completion->update_state($this->cm($course, $cms['manual'], $student->id), COMPLETION_COMPLETE, $student->id);
        $completion->set_module_viewed($this->cm($course, $cms['viewed'], $student->id), $student->id);

        $progress = new progress(get_fast_modinfo($course, $student->id), $student->id);
        $this->assertSame(['total' => 3, 'completed' => 2, 'percentage' => 67], $progress->get_section_progress(1));

        $states = $progress->get_tracked_states();
        $this->assertSame(['s' => 1, 'c' => 1], $states[$cms['manual']->cmid]);
        $this->assertSame(['s' => 1, 'c' => 1], $states[$cms['viewed']->cmid]);
        $this->assertSame(['s' => 1, 'c' => 0], $states[$cms['assign']->cmid]);
        $this->assertSame(['s' => 2, 'c' => 0], $states[$cms['other']->cmid]);
        $this->assertArrayNotHasKey($cms['hidden']->cmid, $states);
        $this->assertArrayNotHasKey($cms['untracked']->cmid, $states);
    }

    /**
     * Activities with some conditions met are in progress on the Kanban board.
     */
    public function test_activity_states(): void {
        $this->resetAfterTest();
        [$course, $student, $cms] = $this->create_course_with_activities();

        $completion = new \completion_info($course);
        $completion->update_state($this->cm($course, $cms['manual'], $student->id), COMPLETION_COMPLETE, $student->id);
        // Viewed but not submitted: one of the two conditions is met.
        $completion->set_module_viewed($this->cm($course, $cms['assign'], $student->id), $student->id);

        $progress = new progress(get_fast_modinfo($course, $student->id), $student->id);
        $states = $progress->get_activity_states(1);
        $this->assertSame(progress::STATE_COMPLETE, $states[$cms['manual']->cmid]);
        $this->assertSame(progress::STATE_PENDING, $states[$cms['viewed']->cmid]);
        $this->assertSame(progress::STATE_INPROGRESS, $states[$cms['assign']->cmid]);
        $this->assertSame(progress::STATE_PENDING, $states[$cms['untracked']->cmid]);
        $this->assertArrayNotHasKey($cms['hidden']->cmid, $states);
    }

    /**
     * Activities inside subsections count for the parent section; the subsection itself does not.
     */
    public function test_subsections(): void {
        $this->resetAfterTest();
        if (!\core_component::get_component_directory('mod_subsection')) {
            $this->markTestSkipped('mod_subsection is not installed.');
        }
        // Subsections are disabled by default in Moodle 4.5.
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'letstudy', 'numsections' => 1, 'enablecompletion' => 1]);
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');

        $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $subsection = $generator->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $delegated = get_fast_modinfo($course)->get_cm($subsection->cmid)->get_delegated_section_info();
        $inner = $generator->create_module('page', [
            'course' => $course->id, 'section' => $delegated->section, 'completion' => COMPLETION_TRACKING_MANUAL,
        ]);

        $completion = new \completion_info($course);
        $completion->update_state($this->cm($course, $inner, $student->id), COMPLETION_COMPLETE, $student->id);

        $progress = new progress(get_fast_modinfo($course, $student->id), $student->id);
        $this->assertSame(2, $progress->get_activity_count(1));
        $this->assertSame(['total' => 2, 'completed' => 1, 'percentage' => 50], $progress->get_section_progress(1));
        $this->assertSame(['s' => 1, 'c' => 1], $progress->get_tracked_states()[$inner->cmid]);
    }

    /**
     * Course progress and the next activity to do, for students; teachers are not tracked.
     */
    public function test_course_progress_and_next_activity(): void {
        $this->resetAfterTest();
        [$course, $student, $cms] = $this->create_course_with_activities();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $progress = new progress(get_fast_modinfo($course, $student->id), $student->id);
        $this->assertTrue($progress->is_tracked_user());
        $this->assertSame(['total' => 4, 'completed' => 0, 'percentage' => 0], $progress->get_course_progress());
        $this->assertEquals($cms['manual']->cmid, $progress->get_next_activity()->id);

        $completion = new \completion_info($course);
        $completion->update_state($this->cm($course, $cms['manual'], $student->id), COMPLETION_COMPLETE, $student->id);
        $completion->set_module_viewed($this->cm($course, $cms['viewed'], $student->id), $student->id);

        $progress = new progress(get_fast_modinfo($course, $student->id), $student->id);
        $this->assertSame(['total' => 4, 'completed' => 2, 'percentage' => 50], $progress->get_course_progress());
        $this->assertEquals($cms['assign']->cmid, $progress->get_next_activity()->id);

        $this->assertFalse((new progress(get_fast_modinfo($course, $teacher->id), $teacher->id))->is_tracked_user());
    }

    /**
     * Without course completion nothing is tracked.
     */
    public function test_completion_disabled(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'letstudy', 'numsections' => 1, 'enablecompletion' => 0]);
        $generator->create_module('page', ['course' => $course->id, 'section' => 1]);

        $this->setAdminUser();
        $progress = new progress(get_fast_modinfo($course, get_admin()->id), get_admin()->id);
        $this->assertSame(1, $progress->get_activity_count(1));
        $this->assertSame(['total' => 0, 'completed' => 0, 'percentage' => 0], $progress->get_section_progress(1));
        $this->assertSame([], $progress->get_tracked_states());
    }
}
