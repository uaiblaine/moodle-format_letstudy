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
 * Unit tests for the Letstudy course format class.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_letstudy
 * @covers     \format_letstudy\observer
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\format_letstudy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class lib_test extends \advanced_testcase {
    /**
     * Load the format library.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/format/lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Asserts that a URL points to a Moodle script, whatever the wwwroot of the site.
     *
     * @param string $path script path relative to wwwroot, for example /course/view.php
     * @param \moodle_url $url
     */
    protected function assert_url_path(string $path, \moodle_url $url): void {
        $this->assertSame((new \moodle_url($path))->out_omit_querystring(), $url->out_omit_querystring());
    }

    /**
     * New courses use the defaults configured by the site administrator.
     */
    public function test_new_course_uses_site_defaults(): void {
        $this->resetAfterTest();
        set_config('defaultlayout', 'kanban', 'format_letstudy');
        set_config('defaultbrandcolor', '#123456', 'format_letstudy');
        set_config('defaultprogressstyle', 'linear', 'format_letstudy');
        set_config('defaultanimations', '0', 'format_letstudy');

        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $options = course_get_format($course)->get_format_options();

        $this->assertSame('kanban', $options['sectionlayout']);
        $this->assertSame('#123456', $options['brandcolor']);
        $this->assertSame('linear', $options['progressstyle']);
        $this->assertEquals(0, $options['enableanimations']);
    }

    /**
     * The course display option has no effect in this format, so it is a hidden field in the form.
     */
    public function test_coursedisplay_is_hidden(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 1]);
        $options = course_get_format($course)->course_format_options(true);
        $this->assertSame('hidden', $options['coursedisplay']['element_type']);
        $this->assertSame('select', $options['sectionlayout']['element_type']);
        $this->assertCount(count(\format_letstudy\local\options::LAYOUTS), $options['sectionlayout']['element_attributes'][0]);
    }

    /**
     * Invalid course option values are replaced before they are stored.
     */
    public function test_invalid_course_options_are_cleaned(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $format = course_get_format($course);

        $format->update_course_format_options([
            'sectionlayout' => 'unknown',
            'cardcolumns' => 9,
            'brandcolor' => 'red; background: url(https://example.com/x)',
            'secondarycolor' => '#00ff00',
        ]);
        $options = course_get_format($course->id)->get_format_options();

        $this->assertSame('cards', $options['sectionlayout']);
        $this->assertEquals(3, $options['cardcolumns']);
        $this->assertSame(\format_letstudy\local\options::BRAND_COLOR, $options['brandcolor']);
        $this->assertSame('#00ff00', $options['secondarycolor']);
    }

    /**
     * The course edit form rejects colours that are not HEX codes.
     */
    public function test_edit_form_validation(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 1]);
        $format = course_get_format($course);

        $this->assertSame([], $format->edit_form_validation(['brandcolor' => '#fff', 'secondarycolor' => '#FF6D00'], [], []));
        $errors = $format->edit_form_validation(['brandcolor' => 'blue', 'secondarycolor' => '#FF6D00'], [], []);
        $this->assertArrayHasKey('brandcolor', $errors);
        $this->assertArrayNotHasKey('secondarycolor', $errors);
    }

    /**
     * Section options are cleaned before they are stored.
     */
    public function test_section_options_are_cleaned(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $format = course_get_format($course);
        $section = get_fast_modinfo($course)->get_section_info(1);

        $format->update_section_format_options([
            'id' => $section->id,
            'sectioncolor' => '#E91E63"; color: red',
            'sectionimage' => 'javascript:alert(1)',
            'sectionicon' => 'fa-star" onmouseover="x()',
        ]);
        $options = course_get_format($course->id)->get_format_options($section);

        $this->assertSame('', $options['sectioncolor']);
        $this->assertSame('', $options['sectionimage']);
        $this->assertSame('fa-star onmouseoverx', $options['sectionicon']);

        $format->update_section_format_options([
            'id' => $section->id,
            'sectioncolor' => '#E91E63',
            'sectionimage' => 'https://example.com/card.jpg',
            'sectionicon' => 'fa-flask',
        ]);
        $options = course_get_format($course->id)->get_format_options($section);
        $this->assertSame('#E91E63', $options['sectioncolor']);
        $this->assertSame('https://example.com/card.jpg', $options['sectionimage']);
        $this->assertSame('fa-flask', $options['sectionicon']);
    }

    /**
     * Section URLs follow the core logic of every supported Moodle version.
     */
    public function test_get_view_url(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 3]);
        $format = course_get_format($course);
        $section2 = get_fast_modinfo($course)->get_section_info(2);

        // Plain section link: course page with an anchor.
        $url = $format->get_view_url(2);
        $this->assert_url_path('/course/view.php', $url);
        $this->assertStringEndsWith('#section-2', $url->out(false));

        // Navigation links go to the section page.
        $url = $format->get_view_url($section2, ['navigation' => true]);
        $this->assert_url_path('/course/section.php', $url);
        $this->assertEquals($section2->id, $url->get_param('id'));

        // Return to a section page, old style (section number) and new style (section id).
        $url = $format->get_view_url(null, ['sr' => 2]);
        $this->assert_url_path('/course/section.php', $url);
        $this->assertEquals($section2->id, $url->get_param('id'));
        $url = $format->get_view_url(null, ['pagesectionid' => $section2->id]);
        $this->assert_url_path('/course/section.php', $url);
        $this->assertEquals($section2->id, $url->get_param('id'));

        // No page section: course page.
        $url = $format->get_view_url(null, ['pagesectionid' => null]);
        $this->assert_url_path('/course/view.php', $url);
        $this->assertEquals($course->id, $url->get_param('id'));
    }

    /**
     * Subsections are displayed inside the page of their parent section.
     */
    public function test_get_view_url_subsection(): void {
        $this->resetAfterTest();
        if (!\core_component::get_component_directory('mod_subsection')) {
            $this->markTestSkipped('mod_subsection is not installed.');
        }
        // Subsections are disabled by default in Moodle 4.5.
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $modinfo = get_fast_modinfo($course);
        $delegated = $modinfo->get_cm($subsection->cmid)->get_delegated_section_info();
        $parent = $modinfo->get_section_info(1);

        $url = course_get_format($course)->get_view_url($delegated, ['navigation' => true]);
        $this->assert_url_path('/course/section.php', $url);
        $this->assertEquals($parent->id, $url->get_param('id'));
        $this->assertStringEndsWith('#section-' . $delegated->section, $url->out(false));
    }

    /**
     * The highlight marker works without deprecated calls.
     */
    public function test_set_marker(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 3]);

        \format_letstudy::set_marker($course->id, 2);
        $this->assertEquals(2, $DB->get_field('course', 'marker', ['id' => $course->id]));
        $this->assertTrue(course_get_format($course->id)->is_section_current(2));

        \format_letstudy::set_marker($course->id, 0);
        $this->assertEquals(0, $DB->get_field('course', 'marker', ['id' => $course->id]));
        $this->assertDebuggingNotCalled();
    }

    /**
     * The reactive highlight actions of the format update the marker.
     */
    public function test_stateactions_highlight(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 3]);
        $modinfo = get_fast_modinfo($course);
        $section2 = $modinfo->get_section_info(2);

        $actions = new \format_letstudy\courseformat\stateactions();
        $updates = new \core_courseformat\stateupdates(course_get_format($course));
        $actions->section_highlight($updates, $course, [$section2->id]);
        $this->assertEquals(2, $DB->get_field('course', 'marker', ['id' => $course->id]));

        $course = get_course($course->id);
        $updates = new \core_courseformat\stateupdates(course_get_format($course));
        $actions->section_unhighlight($updates, $course, [$section2->id]);
        $this->assertEquals(0, $DB->get_field('course', 'marker', ['id' => $course->id]));
        $this->assertDebuggingNotCalled();
    }

    /**
     * Deleting a section deletes its uploaded image.
     */
    public function test_section_delete_removes_image(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 2]);
        $context = \context_course::instance($course->id);
        $section = get_fast_modinfo($course)->get_section_info(2);

        $fs = get_file_storage();
        $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'format_letstudy',
            'filearea' => 'sectionimage',
            'itemid' => $section->id,
            'filepath' => '/',
            'filename' => 'card.png',
        ], 'image');
        $this->assertFalse($fs->is_area_empty($context->id, 'format_letstudy', 'sectionimage', $section->id));

        \core_courseformat\formatactions::section($course->id)->delete($section, true);
        $this->assertTrue($fs->is_area_empty($context->id, 'format_letstudy', 'sectionimage', $section->id));
    }

    /**
     * The new course form works without the maxsections setting removed in Moodle 5.1.
     */
    public function test_create_edit_form_elements_without_maxsections(): void {
        global $CFG, $COURSE;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/formslib.php');
        unset_config('maxsections', 'moodlecourse');

        $course = $this->getDataGenerator()->create_course(['format' => 'letstudy', 'numsections' => 1]);
        $format = course_get_format($course);
        // A new course is edited in the site context.
        $COURSE = get_site();
        $mform = new \MoodleQuickForm('test', 'post', '');
        $format->create_edit_form_elements($mform, false);

        $this->assertTrue($mform->elementExists('numsections'));
        $this->assertSame('hidden', $mform->getElement('numsections')->getType());
        $this->assertDebuggingNotCalled();
    }
}
