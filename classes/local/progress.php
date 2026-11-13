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

use cm_info;
use completion_info;
use core_completion\cm_completion_details;
use course_modinfo;

/**
 * Activity counts and completion progress of the course sections, for one user.
 *
 * Activities inside delegated sections (subsections) belong to their parent section.
 * Only the activities that the user can access are counted, so that a section can
 * always reach 100%.
 *
 * @package    format_letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress {
    /** @var string The activity is complete. */
    public const STATE_COMPLETE = 'complete';

    /** @var string Some completion conditions are met, or the activity was attempted but failed. */
    public const STATE_INPROGRESS = 'inprogress';

    /** @var string Nothing done yet, or the activity has no completion tracking. */
    public const STATE_PENDING = 'pending';

    /** @var course_modinfo */
    protected $modinfo;

    /** @var int */
    protected $userid;

    /** @var completion_info */
    protected $completioninfo;

    /** @var cm_info[][] Countable activities of each top level section, keyed by section number. */
    protected $sectioncms = null;

    /** @var cm_completion_details[] Cached completion details, keyed by cmid. */
    protected $details = [];

    /**
     * Constructor.
     *
     * @param course_modinfo $modinfo
     * @param int $userid
     */
    public function __construct(course_modinfo $modinfo, int $userid) {
        $this->modinfo = $modinfo;
        $this->userid = $userid;
        $this->completioninfo = new completion_info($modinfo->get_course());
    }

    /**
     * Returns the activities the user can see in a section, including the ones in its subsections.
     *
     * The modules that only delegate a section (for example mod_subsection) are not included.
     *
     * @param int $sectionnum
     * @return cm_info[]
     */
    public function get_section_cms(int $sectionnum): array {
        if ($this->sectioncms === null) {
            $this->sectioncms = [];
            foreach ($this->modinfo->get_section_info_all() as $section) {
                if ($section->is_delegated()) {
                    continue;
                }
                // Nothing counts in a section the user cannot enter.
                $this->sectioncms[$section->section] = $section->uservisible ? $this->collect_cms($section->section, []) : [];
            }
        }
        return $this->sectioncms[$sectionnum] ?? [];
    }

    /**
     * Collects the visible activities of a section, descending into delegated sections.
     *
     * @param int $sectionnum
     * @param int[] $visited section numbers already collected, to stop on unexpected loops
     * @return cm_info[]
     */
    protected function collect_cms(int $sectionnum, array $visited): array {
        $visited[] = $sectionnum;
        $cms = [];
        foreach ($this->modinfo->get_sections()[$sectionnum] ?? [] as $cmid) {
            $cm = $this->modinfo->get_cm($cmid);
            if (!empty($cm->deletioninprogress)) {
                continue;
            }
            $delegated = $cm->get_delegated_section_info();
            if ($delegated) {
                if ($cm->uservisible && $delegated->uservisible && !in_array((int)$delegated->section, $visited, true)) {
                    $cms = array_merge($cms, $this->collect_cms((int)$delegated->section, $visited));
                }
                continue;
            }
            if ($cm->uservisible) {
                $cms[] = $cm;
            }
        }
        return $cms;
    }

    /**
     * Number of activities the user can see in the section.
     *
     * @param int $sectionnum
     * @return int
     */
    public function get_activity_count(int $sectionnum): int {
        return count($this->get_section_cms($sectionnum));
    }

    /**
     * Whether completion tracking is enabled for the activity.
     *
     * @param cm_info $cm
     * @return bool
     */
    public function is_tracked(cm_info $cm): bool {
        return $this->completioninfo->is_enabled() && $this->completioninfo->is_enabled($cm) != COMPLETION_TRACKING_NONE;
    }

    /**
     * Whether the user has completed the activity, using the same rules as the core completion info.
     *
     * @param cm_info $cm
     * @return bool
     */
    public function is_complete(cm_info $cm): bool {
        return $this->get_details($cm)->is_overall_complete();
    }

    /**
     * Completion progress of a section.
     *
     * @param int $sectionnum
     * @return array with the keys total, completed and percentage
     */
    public function get_section_progress(int $sectionnum): array {
        $total = 0;
        $completed = 0;
        foreach ($this->get_section_cms($sectionnum) as $cm) {
            if (!$this->is_tracked($cm)) {
                continue;
            }
            $total++;
            if ($this->is_complete($cm)) {
                $completed++;
            }
        }
        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total ? (int)round($completed * 100 / $total) : 0,
        ];
    }

    /**
     * Whether the completion of the user is tracked in the course (students, not teachers or admins).
     *
     * @return bool
     */
    public function is_tracked_user(): bool {
        return $this->completioninfo->is_enabled() && $this->completioninfo->is_tracked_user($this->userid);
    }

    /**
     * Completion progress of the whole course, including the General section.
     *
     * @return array with the keys total, completed and percentage
     */
    public function get_course_progress(): array {
        $total = 0;
        $completed = 0;
        foreach ($this->modinfo->get_section_info_all() as $section) {
            if ($section->is_delegated()) {
                continue;
            }
            $values = $this->get_section_progress($section->section);
            $total += $values['total'];
            $completed += $values['completed'];
        }
        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total ? (int)round($completed * 100 / $total) : 0,
        ];
    }

    /**
     * The first tracked activity, in course order, that the user has not completed yet.
     *
     * @return cm_info|null
     */
    public function get_next_activity(): ?cm_info {
        foreach ($this->modinfo->get_section_info_all() as $section) {
            if ($section->is_delegated()) {
                continue;
            }
            foreach ($this->get_section_cms($section->section) as $cm) {
                if ($cm->url && $this->is_tracked($cm) && !$this->is_complete($cm)) {
                    return $cm;
                }
            }
        }
        return null;
    }

    /**
     * Completion state of every tracked activity, for the live progress updates in the browser.
     *
     * @return array cmid => ['s' => top level section number, 'c' => 1 when complete, otherwise 0]
     */
    public function get_tracked_states(): array {
        $states = [];
        foreach ($this->modinfo->get_section_info_all() as $section) {
            if ($section->is_delegated() || !$section->section) {
                continue;
            }
            foreach ($this->get_section_cms($section->section) as $cm) {
                if ($this->is_tracked($cm)) {
                    $states[$cm->id] = ['s' => (int)$section->section, 'c' => $this->is_complete($cm) ? 1 : 0];
                }
            }
        }
        return $states;
    }

    /**
     * Kanban state of one activity: complete, in progress or pending.
     *
     * An activity is in progress when at least one of its automatic completion conditions
     * is met (for example it was viewed) or it was attempted without reaching a pass grade.
     *
     * @param cm_info $cm
     * @return string one of the STATE_* constants
     */
    public function get_activity_state(cm_info $cm): string {
        if (!$this->is_tracked($cm)) {
            return self::STATE_PENDING;
        }
        $details = $this->get_details($cm, true);
        if ($details->is_overall_complete()) {
            return self::STATE_COMPLETE;
        }
        if ($details->get_overall_completion() == COMPLETION_COMPLETE_FAIL) {
            return self::STATE_INPROGRESS;
        }
        foreach ($details->get_details() as $detail) {
            if (in_array((int)$detail->status, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true)) {
                return self::STATE_INPROGRESS;
            }
        }
        return self::STATE_PENDING;
    }

    /**
     * Kanban state of every activity in a section and its subsections.
     *
     * @param int $sectionnum
     * @return string[] cmid => state
     */
    public function get_activity_states(int $sectionnum): array {
        $states = [];
        foreach ($this->get_section_cms($sectionnum) as $cm) {
            $states[$cm->id] = $this->get_activity_state($cm);
        }
        return $states;
    }

    /**
     * Returns the cached completion details of an activity for the user.
     *
     * @param cm_info $cm
     * @param bool $withconditions whether the per condition details are needed
     * @return cm_completion_details
     */
    protected function get_details(cm_info $cm, bool $withconditions = false): cm_completion_details {
        $key = $cm->id . ($withconditions ? ':full' : '');
        if (!isset($this->details[$key])) {
            $this->details[$key] = new cm_completion_details($this->completioninfo, $cm, $this->userid, $withconditions);
        }
        return $this->details[$key];
    }
}
