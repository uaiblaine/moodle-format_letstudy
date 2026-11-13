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
 * Contains the content output class for the Letstudy course format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_letstudy\output\courseformat;

use core_courseformat\output\local\content as content_base;
use format_letstudy\local\options;
use format_letstudy\local\progress;
use renderer_base;

/**
 * Class to render the course content for the Letstudy format.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content extends content_base {
    /**
     * @var bool Letstudy format has add section after each section.
     */
    protected $hasaddsection = true;

    /** @var float Circumference of the circular progress ring (radius 36). */
    protected const CIRCUMFERENCE = 226.19;

    /**
     * Get the name of the template to use for this templatable.
     *
     * @param \renderer_base $renderer The renderer requesting the template name
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string {
        return 'format_letstudy/local/content';
    }

    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * @param renderer_base $output typically, the renderer that's calling this function
     * @return \stdClass data context for a mustache template
     */
    public function export_for_template(renderer_base $output) {
        global $PAGE, $USER;

        // Get format options BEFORE parent export to determine display mode.
        $format = $this->format;
        $course = $format->get_course();
        $formatoptions = $format->get_format_options();
        $defaults = options::site_defaults();
        $layout = options::clean_choice($formatoptions['sectionlayout'] ?? $defaults['sectionlayout'], options::LAYOUTS);

        // Load AMD modules (pass layout to JS for reliable detection).
        $PAGE->requires->js_call_amd('format_letstudy/mutations', 'init');
        $PAGE->requires->js_call_amd('format_letstudy/letstudy', 'init', [$layout]);

        // Always force single-page display so section data includes activities (cmlist).
        // Our format handles navigation (cards/list link to section pages, tabs/timeline
        // show activities inline). Without this, sections render as summary-only (empty).
        $originaldisplay = $course->coursedisplay ?? COURSE_DISPLAY_SINGLEPAGE;
        $course->coursedisplay = COURSE_DISPLAY_SINGLEPAGE;

        // Get core template data (uses coursedisplay to decide section content depth).
        $data = parent::export_for_template($output);

        // Restore original display setting.
        $course->coursedisplay = $originaldisplay;

        // Add format settings to template data. Values that go into attributes are cleaned again
        // here, because older versions stored them without validation.
        $data->sectionlayout = $layout;
        $data->cardcolumns = options::clean_columns($formatoptions['cardcolumns'] ?? $defaults['cardcolumns']);
        $data->showprogress = !empty($formatoptions['showprogress']);
        $data->progressstyle = options::clean_choice($formatoptions['progressstyle'] ?? '', options::PROGRESS_STYLES);
        $data->brandcolor = options::clean_color($formatoptions['brandcolor'] ?? '') ?: $defaults['brandcolor'];
        $data->secondarycolor = options::clean_color($formatoptions['secondarycolor'] ?? '') ?: $defaults['secondarycolor'];
        $data->enableanimations = !empty($formatoptions['enableanimations']);
        $data->animationstyle = options::clean_choice($formatoptions['animationstyle'] ?? '', options::ANIMATIONS);
        $data->showsectionicon = !empty($formatoptions['showsectionicon']);
        foreach (options::LAYOUTS as $name) {
            $data->{'islayout' . $name} = ($layout === $name);
        }

        // Editing mode flag.
        $data->isediting = $PAGE->user_is_editing();

        // Progress style booleans.
        $data->iscircular = ($data->progressstyle === 'circular');
        $data->islinear = ($data->progressstyle === 'linear');

        $modinfo = get_fast_modinfo($course);
        $progress = new progress($modinfo, $USER->id);
        $calculateprogress = $data->showprogress || $data->islayoutkanban;

        // Uploaded section images, loaded with a single query.
        $coursecontext = \context_course::instance($course->id);
        $images = [];
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $coursecontext->id,
            'format_letstudy',
            'sectionimage',
            false,
            'itemid, filepath, filename',
            false
        );
        foreach ($files as $file) {
            if (!isset($images[$file->get_itemid()])) {
                $images[$file->get_itemid()] = $file;
            }
        }

        // Separate section 0 (General) from other sections and add icons/colors/urls/progress.
        $generalsection = null;
        $coursesections = [];
        $defaulticons = ['fa-book', 'fa-flask', 'fa-graduation-cap', 'fa-pencil', 'fa-star',
            'fa-lightbulb-o', 'fa-cogs', 'fa-trophy', 'fa-puzzle-piece', 'fa-rocket'];
        $firstfound = false;
        foreach ($data->sections ?? [] as $sectiondata) {
            $sectionnum = (int)($sectiondata->num ?? 0);
            if ($sectionnum == 0) {
                $generalsection = $sectiondata;
                continue;
            }
            $sectioninfo = $modinfo->get_section_info($sectionnum);
            if (!$sectioninfo) {
                continue;
            }

            // Section format options (icon, color, image).
            $sectionoptions = $format->get_format_options($sectioninfo);
            $icon = options::clean_icon($sectionoptions['sectionicon'] ?? '');
            $sectiondata->sectionicon = $icon ?: $defaulticons[($sectionnum - 1) % count($defaulticons)];
            $sectiondata->sectioncolor = options::clean_color($sectionoptions['sectioncolor'] ?? '');
            $sectiondata->hassectioncolor = ($sectiondata->sectioncolor !== '');

            // Section image: uploaded file first, then URL fallback.
            $sectiondata->sectionimage = '';
            if (isset($images[$sectioninfo->id])) {
                $file = $images[$sectioninfo->id];
                $sectiondata->sectionimage = options::escape_css_url(\moodle_url::make_pluginfile_url(
                    $coursecontext->id,
                    'format_letstudy',
                    'sectionimage',
                    $sectioninfo->id,
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false));
            } else if (!empty($sectionoptions['sectionimage'])) {
                $sectiondata->sectionimage = options::clean_image_url($sectionoptions['sectionimage']);
            }
            $sectiondata->hassectionimage = ($sectiondata->sectionimage !== '');

            // Access, visibility and highlight status.
            $this->add_section_status($sectiondata, $sectioninfo);

            // Section URL (link to section page). Sections the user cannot enter get no link,
            // because section.php would only redirect back to the course with an error.
            $sectiondata->sectionurl = $sectiondata->islocked
                ? ''
                : (new \moodle_url('/course/section.php', ['id' => $sectioninfo->id]))->out(false);

            // Section title and activity count (including subsection activities).
            $sectiondata->sectiontitle = $format->get_section_name($sectioninfo);
            $sectiondata->activitycount = $progress->get_activity_count($sectionnum);

            if ($calculateprogress) {
                $this->add_section_progress($sectiondata, $progress->get_section_progress($sectionnum));
            }

            $sectiondata->sectionindex = $sectionnum - 1;
            $sectiondata->isfirstsection = !$firstfound;
            $firstfound = true;
            $coursesections[] = $sectiondata;
        }

        // Set separated sections.
        $data->initialsection = $generalsection;
        $data->sections = $coursesections;

        // Completion state of the tracked activities, used to update the progress without a page reload.
        $data->progressjson = $data->showprogress ? json_encode((object)$progress->get_tracked_states()) : '';

        // Activity states for the activity-level Kanban board of the section page.
        if ($data->islayoutkanban && $format->get_sectionid()) {
            $pagesection = $modinfo->get_section_info_by_id($format->get_sectionid());
            $states = $pagesection ? $progress->get_activity_states($pagesection->section) : [];
            $data->activitystatesjson = json_encode((object)$states);
        }

        // Group sections for kanban layout.
        if ($data->islayoutkanban) {
            $data->kanban_pending = [];
            $data->kanban_inprogress = [];
            $data->kanban_complete = [];
            foreach ($coursesections as $section) {
                if (!empty($section->progress_complete)) {
                    $data->kanban_complete[] = $section;
                } else if (!empty($section->progress_inprogress)) {
                    $data->kanban_inprogress[] = $section;
                } else {
                    $data->kanban_pending[] = $section;
                }
            }
            $data->has_kanban_pending = !empty($data->kanban_pending);
            $data->has_kanban_inprogress = !empty($data->kanban_inprogress);
            $data->has_kanban_complete = !empty($data->kanban_complete);
            $data->kanban_pending_count = count($data->kanban_pending);
            $data->kanban_inprogress_count = count($data->kanban_inprogress);
            $data->kanban_complete_count = count($data->kanban_complete);
        }

        return $data;
    }

    /**
     * Adds the access, visibility and highlight flags of a section to its template data.
     *
     * @param \stdClass $sectiondata
     * @param \section_info $sectioninfo
     */
    protected function add_section_status(\stdClass $sectiondata, \section_info $sectioninfo): void {
        $course = $this->format->get_course();

        // The user cannot enter the section (restricted, or hidden and shown as not available).
        $sectiondata->islocked = !$sectioninfo->uservisible;
        // The section has access restrictions (teachers also see them when they can enter).
        $sectiondata->hasrestrictions = !empty($sectioninfo->availableinfo);
        // Hidden from students, as seen by teachers.
        $sectiondata->ishiddenfromstudents = !$sectioninfo->visible && $sectioninfo->uservisible;
        $sectiondata->iscurrent = $this->format->is_section_current($sectioninfo);

        $text = '';
        if ($sectiondata->hasrestrictions) {
            $text = \core_availability\info::format_info($sectioninfo->availableinfo, $course);
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
        }
        if ($text === '' && $sectiondata->islocked) {
            $text = get_string('notavailable');
        }
        $sectiondata->availabilitytext = $text;
        $sectiondata->hasstatus = $sectiondata->islocked || $sectiondata->hasrestrictions
            || $sectiondata->ishiddenfromstudents || $sectiondata->iscurrent;
    }

    /**
     * Adds the progress values of a section to its template data.
     *
     * @param \stdClass $sectiondata
     * @param array $values with the keys total, completed and percentage
     */
    protected function add_section_progress(\stdClass $sectiondata, array $values): void {
        ['total' => $total, 'completed' => $completed, 'percentage' => $percentage] = $values;
        $sectiondata->progress_total = $total;
        $sectiondata->progress_completed = $completed;
        $sectiondata->progress_percentage = $percentage;
        $sectiondata->progress_has_items = ($total > 0);
        $sectiondata->progress_text = get_string('progressof', 'format_letstudy', [
            'completed' => $completed,
            'total' => $total,
        ]);
        // SVG dashoffset for circular progress (circumference = 2 * pi * 36).
        $sectiondata->progress_circumference = self::CIRCUMFERENCE;
        $sectiondata->progress_dashoffset = round(self::CIRCUMFERENCE * (100 - $percentage) / 100, 2);
        // Status booleans for the path, map and kanban layouts.
        $sectiondata->progress_complete = ($total > 0 && $completed == $total);
        $sectiondata->progress_inprogress = ($completed > 0 && $completed < $total);
        $sectiondata->progress_pending = ($completed == 0);
    }
}
