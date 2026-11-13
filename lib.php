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
 * Main class for the Letstudy course format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/format/lib.php');

use core\output\inplace_editable;

/**
 * Letstudy course format class.
 *
 * A highly configurable course format with 19 visual layouts (Cards, Tabs, List,
 * Timeline, Path, Kanban, Metro, Map, Bookshelf, Polaroid, Accordion, Step by step,
 * Dashboard, Weekly planner, Masonry, Mind map, Knowledge tree, Game levels, Space journey),
 * section progress tracking, animations, and customizable colors.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_letstudy extends core_courseformat\base {
    /**
     * Returns true if this course format uses sections.
     *
     * @return bool
     */
    public function uses_sections() {
        return true;
    }

    /**
     * Returns true if this course format uses the course index.
     *
     * @return bool
     */
    public function uses_course_index() {
        return true;
    }

    /**
     * Returns whether this format uses indentation.
     *
     * @return bool
     */
    public function uses_indentation(): bool {
        return (get_config('format_letstudy', 'indentation')) ? true : false;
    }

    /**
     * Returns the display name of the given section.
     *
     * @param int|stdClass $section Section object from database or just field section.section
     * @return string Display name that the course format prefers
     */
    public function get_section_name($section) {
        $section = $this->get_section($section);
        if ((string)$section->name !== '') {
            return format_string(
                $section->name,
                true,
                ['context' => context_course::instance($this->courseid)]
            );
        } else {
            return $this->get_default_section_name($section);
        }
    }

    /**
     * Returns the default section name.
     *
     * @param int|stdClass $section Section object from database or just field course_sections section
     * @return string The default value for the section name.
     */
    public function get_default_section_name($section) {
        $section = $this->get_section($section);
        if ($section->sectionnum == 0) {
            return get_string('section0name', 'format_letstudy');
        }
        return get_string('newsection', 'format_letstudy');
    }

    /**
     * Generate the title for this section page.
     *
     * @return string the page title
     */
    public function page_title(): string {
        return get_string('sectionoutline');
    }

    /**
     * The URL to use for the specified course (with section).
     *
     * Follows the logic of the core formats in Moodle 5.3 and stays compatible with 4.5,
     * where core still passes the section number in 'sr'.
     *
     * @param int|stdClass|section_info|null $section Section object or section number; null for the course page
     * @param array $options options for view URL. At the moment core uses:
     *     'pagesectionid' (int) the section ID of the page to display (null or 0 for course main page)
     *     'sr' (int) the section number of the page to display (Moodle 5.2 and older)
     *     'navigation' (bool) if true and section not empty, the function returns section page
     * @return moodle_url
     */
    public function get_view_url($section, $options = []) {
        $course = $this->get_course();
        $section = (is_null($section) || $section instanceof section_info) ?
            $section
            : $this->get_section($section, IGNORE_MISSING);

        // Determine the page that has to be displayed.
        if (array_key_exists('pagesectionid', $options)) {
            $pagesectionid = $options['pagesectionid'] ?? null;
            $pagesection = $pagesectionid ? $this->get_modinfo()->get_section_info_by_id($pagesectionid, IGNORE_MISSING) : null;
        } else if (array_key_exists('sr', $options)) {
            $pagesection = !is_null($options['sr']) ? $this->get_section($options['sr'], IGNORE_MISSING) : null;
        } else if ($options['navigation'] ?? false) {
            // Delegated sections (subsections) are displayed inside their parent section page.
            $pagesection = ($section && $section->get_component_instance()) ?
                $section->get_component_instance()->get_parent_section()
                : $section;
        } else {
            $pagesection = null;
        }

        if (is_null($pagesection)) {
            $url = new moodle_url('/course/view.php', ['id' => $course->id]);
        } else {
            $url = new moodle_url('/course/section.php', ['id' => $pagesection->id]);
        }

        if ($section && ($section->id != $pagesection?->id)) {
            $url->set_anchor('section-' . $section->section);
        }

        return $url;
    }

    /**
     * Returns the information about the ajax support.
     *
     * @return stdClass
     */
    public function supports_ajax() {
        $ajaxsupport = new stdClass();
        $ajaxsupport->capable = true;
        return $ajaxsupport;
    }

    /**
     * Returns true to indicate this format supports the reactive course editor components.
     *
     * @return bool
     */
    public function supports_components() {
        return true;
    }

    /**
     * Loads all of the course sections into the navigation.
     *
     * @param global_navigation $navigation
     * @param navigation_node $node The course node within the navigation
     * @return void
     */
    public function extend_course_navigation($navigation, navigation_node $node) {
        global $PAGE;
        if ($navigation->includesectionnum === false) {
            $selectedsection = optional_param('section', null, PARAM_INT);
            if (
                $selectedsection !== null && (!defined('AJAX_SCRIPT') || AJAX_SCRIPT == '0') &&
                    $PAGE->url->compare(new moodle_url('/course/view.php'), URL_MATCH_BASE)
            ) {
                $navigation->includesectionnum = $selectedsection;
            }
        }
        parent::extend_course_navigation($navigation, $node);

        $modinfo = get_fast_modinfo($this->get_course());
        $sections = $modinfo->get_sections();
        if (!isset($sections[0])) {
            $section = $modinfo->get_section_info(0);
            $generalsection = $node->get($section->id, navigation_node::TYPE_SECTION);
            if ($generalsection) {
                $generalsection->remove();
            }
        }
    }

    /**
     * Custom action after section has been moved in AJAX mode.
     *
     * @return array This will be passed in ajax response
     */
    public function ajax_section_move() {
        global $PAGE;
        $titles = [];
        $course = $this->get_course();
        $modinfo = get_fast_modinfo($course);
        $renderer = $this->get_renderer($PAGE);
        if ($renderer && ($sections = $modinfo->get_section_info_all())) {
            foreach ($sections as $number => $section) {
                $titles[$number] = $renderer->section_title($section, $course);
            }
        }
        return ['sectiontitles' => $titles, 'action' => 'move'];
    }

    /**
     * Returns the list of blocks to be automatically added for the newly created course.
     *
     * @return array of default blocks
     */
    public function get_default_blocks() {
        return [
            BLOCK_POS_LEFT => [],
            BLOCK_POS_RIGHT => [],
        ];
    }

    /**
     * Definitions of the additional options that this course format uses for the course.
     *
     * @param bool $foreditform
     * @return array of options
     */
    public function course_format_options($foreditform = false) {
        // Not cached in a static variable: the defaults come from the site settings, which can change
        // during the request (for example in the admin settings page or in unit tests).
        $courseconfig = get_config('moodlecourse');
        $defaults = \format_letstudy\local\options::site_defaults();
        $courseformatoptions = [
            'hiddensections' => [
                'default' => $courseconfig->hiddensections ?? 1,
                'type' => PARAM_INT,
            ],
            'coursedisplay' => [
                'default' => $courseconfig->coursedisplay ?? COURSE_DISPLAY_SINGLEPAGE,
                'type' => PARAM_INT,
            ],
            'sectionlayout' => [
                'default' => $defaults['sectionlayout'],
                'type' => PARAM_ALPHA,
            ],
            'cardcolumns' => [
                'default' => $defaults['cardcolumns'],
                'type' => PARAM_INT,
            ],
            'showprogress' => [
                'default' => $defaults['showprogress'],
                'type' => PARAM_INT,
            ],
            'progressstyle' => [
                'default' => $defaults['progressstyle'],
                'type' => PARAM_ALPHA,
            ],
            'brandcolor' => [
                'default' => $defaults['brandcolor'],
                'type' => PARAM_RAW,
            ],
            'secondarycolor' => [
                'default' => $defaults['secondarycolor'],
                'type' => PARAM_RAW,
            ],
            'enableanimations' => [
                'default' => $defaults['enableanimations'],
                'type' => PARAM_INT,
            ],
            'animationstyle' => [
                'default' => $defaults['animationstyle'],
                'type' => PARAM_ALPHA,
            ],
            'showsectionicon' => [
                'default' => 1,
                'type' => PARAM_INT,
            ],
        ];
        if (!$foreditform) {
            return $courseformatoptions;
        }

        $yesno = [
            1 => new lang_string('yes'),
            0 => new lang_string('no'),
        ];
        $courseformatoptionsedit = [
            'hiddensections' => self::hidden_sections_form_option(),
            // The layouts decide how sections are shown, so "Course layout" has no effect: keep the
            // stored value in a hidden field instead of offering a setting that does nothing.
            'coursedisplay' => [
                'label' => $courseformatoptions['coursedisplay']['default'],
                'element_type' => 'hidden',
            ],
            'sectionlayout' => [
                'label' => new lang_string('sectionlayout', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [\format_letstudy\local\options::layout_menu()],
                'help' => 'sectionlayout',
                'help_component' => 'format_letstudy',
            ],
            'cardcolumns' => [
                'label' => new lang_string('cardcolumns', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [array_combine(
                    \format_letstudy\local\options::COLUMNS,
                    \format_letstudy\local\options::COLUMNS
                )],
                'help' => 'cardcolumns',
                'help_component' => 'format_letstudy',
            ],
            'showprogress' => [
                'label' => new lang_string('showprogress', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [$yesno],
                'help' => 'showprogress',
                'help_component' => 'format_letstudy',
            ],
            'progressstyle' => [
                'label' => new lang_string('progressstyle', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [\format_letstudy\local\options::progress_style_menu()],
                'help' => 'progressstyle',
                'help_component' => 'format_letstudy',
            ],
            'brandcolor' => [
                'label' => new lang_string('brandcolor', 'format_letstudy'),
                'element_type' => 'text',
                'element_attributes' => [
                    ['size' => 7, 'maxlength' => 7],
                ],
                'help' => 'brandcolor',
                'help_component' => 'format_letstudy',
            ],
            'secondarycolor' => [
                'label' => new lang_string('secondarycolor', 'format_letstudy'),
                'element_type' => 'text',
                'element_attributes' => [
                    ['size' => 7, 'maxlength' => 7],
                ],
                'help' => 'secondarycolor',
                'help_component' => 'format_letstudy',
            ],
            'enableanimations' => [
                'label' => new lang_string('enableanimations', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [$yesno],
                'help' => 'enableanimations',
                'help_component' => 'format_letstudy',
            ],
            'animationstyle' => [
                'label' => new lang_string('animationstyle', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [\format_letstudy\local\options::animation_menu()],
                'help' => 'animationstyle',
                'help_component' => 'format_letstudy',
            ],
            'showsectionicon' => [
                'label' => new lang_string('showsectionicon', 'format_letstudy'),
                'element_type' => 'select',
                'element_attributes' => [$yesno],
                'help' => 'showsectionicon',
                'help_component' => 'format_letstudy',
            ],
        ];
        return array_merge_recursive($courseformatoptions, $courseformatoptionsedit);
    }

    /**
     * Definitions of the additional options that this course format uses for sections.
     *
     * @param bool $foreditform
     * @return array
     */
    public function section_format_options($foreditform = false) {
        static $sectionformatoptions = false;
        if ($sectionformatoptions === false) {
            $sectionformatoptions = [
                'sectionicon' => [
                    'default' => '',
                    'type' => PARAM_TEXT,
                ],
                'sectioncolor' => [
                    'default' => '',
                    'type' => PARAM_RAW,
                ],
                'sectionimage' => [
                    'default' => '',
                    'type' => PARAM_RAW,
                ],
            ];
        }
        if ($foreditform && !isset($sectionformatoptions['sectionicon']['label'])) {
            $sectionformatoptionsedit = [
                'sectionicon' => [
                    'label' => get_string('sectionicon', 'format_letstudy'),
                    'element_type' => 'text',
                    'element_attributes' => [
                        ['size' => 30, 'placeholder' => 'fa-book'],
                    ],
                    'help' => 'sectionicon',
                    'help_component' => 'format_letstudy',
                ],
                'sectioncolor' => [
                    'label' => get_string('sectioncolor', 'format_letstudy'),
                    'element_type' => 'text',
                    'element_attributes' => [
                        ['size' => 7, 'maxlength' => 7, 'placeholder' => '#FF6D00'],
                    ],
                ],
                'sectionimage' => [
                    'label' => get_string('sectionimage_url', 'format_letstudy'),
                    'element_type' => 'text',
                    'element_attributes' => [
                        ['size' => 60, 'placeholder' => 'https://example.com/image.jpg'],
                    ],
                    'help' => 'sectionimage',
                    'help_component' => 'format_letstudy',
                ],
            ];
            $sectionformatoptions = array_merge_recursive($sectionformatoptions, $sectionformatoptionsedit);
        }
        return $sectionformatoptions;
    }

    /**
     * Adds format options elements to the course/section edit form.
     *
     * @param MoodleQuickForm $mform form the elements are added to.
     * @param bool $forsection 'true' if this is a section edit form, 'false' if this is course edit form.
     * @return array array of references to the added form elements.
     */
    public function create_edit_form_elements(&$mform, $forsection = false) {
        global $COURSE, $PAGE;
        $elements = parent::create_edit_form_elements($mform, $forsection);

        if (!$forsection && (empty($COURSE->id) || $COURSE->id == SITEID)) {
            $courseconfig = get_config('moodlecourse');
            if (isset($courseconfig->maxsections) && self::moodle_branch() < 501) {
                // Moodle 5.0 and older: the teacher chooses the number of sections of the new course.
                $max = (int)$courseconfig->maxsections;
                $element = $mform->addElement('select', 'numsections', get_string('numberweeks'), range(0, $max ?: 52));
                $mform->setType('numsections', PARAM_INT);
                if (is_null($mform->getElementValue('numsections'))) {
                    $mform->setDefault('numsections', $courseconfig->numsections);
                }
            } else {
                // Moodle 5.1 removed the maxsections setting: new courses get the default number of sections.
                $element = $mform->addElement('hidden', 'numsections');
                $mform->setType('numsections', PARAM_INT);
                $mform->setDefault('numsections', $courseconfig->numsections ?? 4);
            }
            array_unshift($elements, $element);
        }

        // Add conditional visibility rules for course-level settings.
        if (!$forsection) {
            // Number of columns only applies to Cards layout.
            $mform->hideIf('cardcolumns', 'sectionlayout', 'neq', 'cards');

            // Animation style only shows when animations are enabled.
            $mform->hideIf('animationstyle', 'enableanimations', 'eq', 0);

            // Progress style only shows when progress is enabled.
            $mform->hideIf('progressstyle', 'showprogress', 'eq', 0);

            // Visual layout picker with a thumbnail for every layout.
            $PAGE->requires->js_call_amd('format_letstudy/layoutpicker', 'init');

            // Add HTML5 color picker next to color text fields.
            $PAGE->requires->js_amd_inline("
                require([], function() {
                    var fields = ['brandcolor', 'secondarycolor'];
                    fields.forEach(function(name) {
                        var input = document.getElementById('id_' + name);
                        if (!input) return;
                        var picker = document.createElement('input');
                        picker.type = 'color';
                        picker.value = input.value || '#1E88E5';
                        picker.style.cssText = 'width:44px;height:36px;padding:2px;' +
                            'border:1px solid #ced4da;border-radius:6px;' +
                            'cursor:pointer;margin-left:8px;vertical-align:middle';
                        picker.addEventListener('input', function() { input.value = this.value; });
                        input.addEventListener('input', function() { try { picker.value = this.value; } catch(e) {} });
                        input.parentNode.insertBefore(picker, input.nextSibling);
                    });
                });
            ");
        }

        // Section-level: add file upload for section image + icon picker.
        if ($forsection) {
            global $PAGE;

            // Load icon picker AMD module.
            $PAGE->requires->js_call_amd('format_letstudy/iconpicker', 'init');

            // Add filemanager for section image upload.
            $sectionid = optional_param('id', 0, PARAM_INT);
            $context = context_course::instance($this->courseid);

            $fileoptions = [
                'maxfiles' => 1,
                'accepted_types' => ['image'],
                'subdirs' => 0,
            ];

            $draftitemid = file_get_submitted_draft_itemid('sectionimage_filemanager');
            file_prepare_draft_area(
                $draftitemid,
                $context->id,
                'format_letstudy',
                'sectionimage',
                $sectionid,
                $fileoptions
            );

            $element = $mform->createElement(
                'filemanager',
                'sectionimage_filemanager',
                get_string('sectionimage_upload', 'format_letstudy'),
                null,
                $fileoptions
            );

            // Insert the filemanager before the URL text field if it exists.
            if ($mform->elementExists('sectionimage')) {
                $mform->insertElementBefore($element, 'sectionimage');
            } else {
                $mform->addElement($element);
            }
            $mform->setDefault('sectionimage_filemanager', $draftitemid);
            $mform->addHelpButton('sectionimage_filemanager', 'sectionimage_upload', 'format_letstudy');
            array_unshift($elements, $element);
        }

        return $elements;
    }

    /**
     * Updates format options for a course.
     *
     * @param stdClass|array $data return value from moodleform::get_data() or array with data
     * @param stdClass $oldcourse if this function is called from update_course()
     * @return bool whether there were any changes to the options values
     */
    public function update_course_format_options($data, $oldcourse = null) {
        $data = self::clean_course_options((array)$data);
        if ($oldcourse !== null) {
            $oldcourse = (array)$oldcourse;
            $options = $this->course_format_options();
            foreach ($options as $key => $unused) {
                if (!array_key_exists($key, $data)) {
                    if (array_key_exists($key, $oldcourse)) {
                        $data[$key] = $oldcourse[$key];
                    }
                }
            }
        }
        return $this->update_format_options($data);
    }

    /**
     * Updates format options for a section.
     *
     * Handles file uploads from the section image filemanager.
     *
     * @param stdClass|array $data return value from moodleform::get_data() or array with data
     * @return bool whether there were any changes to the options values
     */
    public function update_section_format_options($data) {
        $data = (array)$data;

        // Store only values that are safe to render inside class and style attributes.
        if (array_key_exists('sectioncolor', $data)) {
            $data['sectioncolor'] = \format_letstudy\local\options::clean_color($data['sectioncolor']);
        }
        if (array_key_exists('sectionimage', $data)) {
            $data['sectionimage'] = \format_letstudy\local\options::clean_image_url($data['sectionimage']);
        }
        if (array_key_exists('sectionicon', $data)) {
            $data['sectionicon'] = \format_letstudy\local\options::clean_icon($data['sectionicon']);
        }

        // Handle section image file upload.
        if (isset($data['sectionimage_filemanager'])) {
            $sectionid = $data['id'] ?? 0;
            $context = context_course::instance($this->courseid);

            $fileoptions = [
                'maxfiles' => 1,
                'accepted_types' => ['image'],
                'subdirs' => 0,
            ];

            file_save_draft_area_files(
                $data['sectionimage_filemanager'],
                $context->id,
                'format_letstudy',
                'sectionimage',
                $sectionid,
                $fileoptions
            );
        }

        return parent::update_section_format_options($data);
    }

    /**
     * Whether this format allows to delete sections.
     *
     * @param int|stdClass|section_info $section
     * @return bool
     */
    public function can_delete_section($section) {
        return true;
    }

    /**
     * Indicates whether the course format supports the creation of a news forum.
     *
     * @return bool
     */
    public function supports_news() {
        return true;
    }

    /**
     * Returns whether this course format allows the activity to have "triple visibility state".
     *
     * @param stdClass|cm_info $cm course module
     * @param stdClass|section_info $section section where this module is located
     * @return bool
     */
    public function allow_stealth_module_visibility($cm, $section) {
        return !$section->section || $section->visible;
    }

    /**
     * Callback used in WS core_course_edit_section when teacher performs an AJAX action on a section.
     *
     * @param section_info|stdClass $section
     * @param string $action
     * @param int $sr
     * @return null|array any data for the Javascript post-processor
     */
    public function section_action($section, $action, $sr) {
        global $PAGE;

        if ($section->section && ($action === 'setmarker' || $action === 'removemarker')) {
            require_capability('moodle/course:setcurrentsection', context_course::instance($this->courseid));
            self::set_marker($this->courseid, ($action === 'setmarker') ? (int)$section->section : 0);
            return null;
        }

        $rv = parent::section_action($section, $action, $sr);
        $renderer = $PAGE->get_renderer('format_letstudy');

        if (!($section instanceof section_info)) {
            $modinfo = course_modinfo::instance($this->courseid);
            $section = $modinfo->get_section_info($section->section);
        }
        $elementclass = $this->get_output_classname('content\\section\\availability');
        $availability = new $elementclass($this, $section);

        $rv['section_availability'] = $renderer->render($availability);
        return $rv;
    }

    /**
     * Return the plugin configs for external functions.
     *
     * @return array the list of configuration settings
     */
    public function get_config_for_external() {
        $formatoptions = $this->get_format_options();
        $formatoptions['indentation'] = get_config('format_letstudy', 'indentation');
        return $formatoptions;
    }

    /**
     * Get the required javascript files for the course format.
     *
     * @return array The list of javascript files required by the course format.
     */
    public function get_required_jsfiles(): array {
        return [];
    }

    /**
     * Validates the format options of the course edit form.
     *
     * @param array $data array of ("fieldname"=>value) of submitted data
     * @param array $files array of uploaded files "element_name"=>tmp_file_path
     * @param array $errors errors already discovered in edit form validation
     * @return array of "element_name"=>"error_description" if there are errors
     */
    public function edit_form_validation($data, $files, $errors) {
        $formaterrors = [];
        foreach (['brandcolor', 'secondarycolor'] as $name) {
            if (isset($data[$name]) && \format_letstudy\local\options::clean_color($data[$name]) === '') {
                $formaterrors[$name] = get_string('invalidcolor', 'format_letstudy');
            }
        }
        return $formaterrors;
    }

    /**
     * Replaces invalid course option values with the site defaults before they are stored.
     *
     * Only the options present in $data are touched, so partial updates keep working.
     *
     * @param array $data course format option values
     * @return array
     */
    protected static function clean_course_options(array $data): array {
        $options = \format_letstudy\local\options::class;
        $defaults = $options::site_defaults();
        if (array_key_exists('sectionlayout', $data)) {
            $data['sectionlayout'] = in_array($data['sectionlayout'], $options::LAYOUTS, true)
                ? $data['sectionlayout'] : $defaults['sectionlayout'];
        }
        if (array_key_exists('cardcolumns', $data)) {
            $data['cardcolumns'] = $options::clean_columns($data['cardcolumns']);
        }
        if (array_key_exists('progressstyle', $data)) {
            $data['progressstyle'] = in_array($data['progressstyle'], $options::PROGRESS_STYLES, true)
                ? $data['progressstyle'] : $defaults['progressstyle'];
        }
        if (array_key_exists('animationstyle', $data)) {
            $data['animationstyle'] = in_array($data['animationstyle'], $options::ANIMATIONS, true)
                ? $data['animationstyle'] : $defaults['animationstyle'];
        }
        foreach (['brandcolor', 'secondarycolor'] as $name) {
            if (array_key_exists($name, $data)) {
                $data[$name] = $options::clean_color($data[$name]) ?: $defaults[$name];
            }
        }
        return $data;
    }

    /**
     * Marks a section as the current (highlighted) one, or removes the marker.
     *
     * Uses the format actions API of Moodle 5.2 and later, where course_set_marker() is deprecated,
     * and falls back to course_set_marker() on older versions.
     *
     * @param int $courseid
     * @param int $sectionnum section number to highlight, 0 to remove the marker
     */
    public static function set_marker(int $courseid, int $sectionnum): void {
        global $CFG;
        if (method_exists(\core_courseformat\local\sectionactions::class, 'set_marker')) {
            $actions = \core_courseformat\formatactions::section($courseid);
            if ($sectionnum === 0) {
                $actions->remove_all_markers();
            } else {
                $sectioninfo = get_fast_modinfo($courseid)->get_section_info($sectionnum, MUST_EXIST);
                $actions->set_marker($sectioninfo, true);
            }
            return;
        }
        require_once($CFG->dirroot . '/course/lib.php');
        course_set_marker($courseid, $sectionnum);
    }

    /**
     * Returns the edit form definition of the hidden sections option.
     *
     * Moodle 5.1 and later describe each choice in a choice dropdown and deprecate the old
     * help string; older versions use a select with the help button.
     *
     * @return array
     */
    protected static function hidden_sections_form_option(): array {
        if (get_string_manager()->string_exists('hiddensectionsinvisible_description', 'moodle')) {
            $choices = new \core\output\choicelist();
            $choices->set_allow_empty(false);
            $choices->add_option(1, new lang_string('hiddensectionsinvisible'), [
                'description' => new lang_string('hiddensectionsinvisible_description'),
            ]);
            $choices->add_option(0, new lang_string('hiddensectionscollapsed'), [
                'description' => new lang_string('hiddensectionscollapsed_description'),
            ]);
            return [
                'label' => new lang_string('hiddensections'),
                'element_type' => 'choicedropdown',
                'element_attributes' => [$choices],
            ];
        }
        return [
            'label' => new lang_string('hiddensections'),
            'help' => 'hiddensections',
            'help_component' => 'moodle',
            'element_type' => 'select',
            'element_attributes' => [
                [
                    0 => new lang_string('hiddensectionscollapsed'),
                    1 => new lang_string('hiddensectionsinvisible'),
                ],
            ],
        ];
    }

    /**
     * Returns the Moodle branch number, for example 405 or 503.
     *
     * @return int
     */
    protected static function moodle_branch(): int {
        global $CFG;
        return (int)($CFG->branch ?? 0);
    }
}

/**
 * Implements callback inplace_editable() allowing to edit values in-place.
 *
 * @param string $itemtype
 * @param int $itemid
 * @param mixed $newvalue
 * @return inplace_editable
 */
function format_letstudy_inplace_editable($itemtype, $itemid, $newvalue) {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/course/lib.php');
    if ($itemtype === 'sectionname' || $itemtype === 'sectionnamenl') {
        $section = $DB->get_record_sql(
            'SELECT s.* FROM {course_sections} s JOIN {course} c ON s.course = c.id WHERE s.id = ? AND c.format = ?',
            [$itemid, 'letstudy'],
            MUST_EXIST
        );
        return course_get_format($section->course)->inplace_editable_update_section_name($section, $itemtype, $newvalue);
    }
}

/**
 * Serves files for the Letstudy course format plugin.
 *
 * Handles section background images uploaded via the section edit form.
 *
 * @param stdClass $course Course object
 * @param stdClass $cm Course module object (unused)
 * @param context $context Course context
 * @param string $filearea File area name
 * @param array $args Extra path arguments
 * @param bool $forcedownload Force download instead of inline display
 * @param array $options Additional options
 * @return void|false
 */
function format_letstudy_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_COURSE) {
        return false;
    }

    if ($filearea !== 'sectionimage') {
        return false;
    }

    require_course_login($course, true, null, false);

    $itemid = array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'format_letstudy', $filearea, $itemid, $filepath, $filename);

    if (!$file) {
        return false;
    }

    send_stored_file($file, 86400, 0, $forcedownload, $options);
}
