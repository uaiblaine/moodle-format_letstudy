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
 * Main Letstudy course format module.
 *
 * Handles tab switching, live progress updates on manual completion and the
 * activity-level Kanban board. Uses event delegation to work with Moodle's
 * reactive course editor.
 *
 * @module     format_letstudy/letstudy
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import CourseEvents from 'core_course/events';

/**
 * Initialize the tabs functionality using event delegation.
 *
 * @param {HTMLElement} container The format container element.
 */
const initTabs = (container) => {
    // Event delegation for tab switching.
    container.addEventListener('click', (e) => {
        const tab = e.target.closest('.format-letstudy__tab');
        if (!tab) {
            return;
        }

        const target = tab.dataset.target;
        if (!target) {
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        // Deactivate all tabs.
        container.querySelectorAll('.format-letstudy__tab').forEach((t) => {
            t.classList.remove('format-letstudy__tab--active');
            t.setAttribute('aria-selected', 'false');
            t.setAttribute('tabindex', '-1');
        });

        // Deactivate all panels.
        container.querySelectorAll('.format-letstudy__tab-panel').forEach((p) => {
            p.classList.remove('format-letstudy__tab-panel--active');
        });

        // Activate clicked tab.
        tab.classList.add('format-letstudy__tab--active');
        tab.setAttribute('aria-selected', 'true');
        tab.setAttribute('tabindex', '0');

        // Activate corresponding panel.
        const panel = container.querySelector(
            '.format-letstudy__tab-panel[data-sectionnum="' + target + '"]'
        );
        if (panel) {
            panel.classList.add('format-letstudy__tab-panel--active');
        }
    });

    // Keyboard navigation for tabs.
    container.addEventListener('keydown', (e) => {
        const currentTab = e.target.closest('.format-letstudy__tab');
        if (!currentTab) {
            return;
        }
        const tabs = container.querySelectorAll('.format-letstudy__tab');
        const tabArray = Array.from(tabs);
        const currentIndex = tabArray.indexOf(currentTab);
        let nextIndex = -1;

        if (e.key === 'ArrowRight') {
            nextIndex = (currentIndex + 1) % tabArray.length;
        } else if (e.key === 'ArrowLeft') {
            nextIndex = (currentIndex - 1 + tabArray.length) % tabArray.length;
        } else if (e.key === 'Home') {
            nextIndex = 0;
        } else if (e.key === 'End') {
            nextIndex = tabArray.length - 1;
        }

        if (nextIndex >= 0) {
            e.preventDefault();
            tabArray[nextIndex].focus();
            tabArray[nextIndex].click();
        }
    });
};

/**
 * Initialize the step by step layout: one section at a time, with a step bar and previous / next buttons.
 *
 * @param {HTMLElement} container The format container element.
 */
const initStepper = (container) => {
    const stepper = container.querySelector('[data-region="letstudy-stepper"]');
    if (!stepper) {
        return;
    }
    const steps = Array.from(stepper.querySelectorAll('.format-letstudy__step'));
    const panels = Array.from(stepper.querySelectorAll('.format-letstudy__step-panel'));

    /**
     * Show one step.
     *
     * @param {number} index
     * @param {boolean} focus whether to move the focus to the step button
     */
    const show = (index, focus) => {
        if (index < 0 || index >= steps.length) {
            return;
        }
        steps.forEach((step, i) => {
            const active = (i === index);
            step.classList.toggle('format-letstudy__step--active', active);
            step.setAttribute('aria-selected', active ? 'true' : 'false');
            step.setAttribute('tabindex', active ? '0' : '-1');
            panels[i].hidden = !active;
        });
        panels[index].querySelector('[data-action="letstudy-step-prev"]').disabled = (index === 0);
        panels[index].querySelector('[data-action="letstudy-step-next"]').disabled = (index === steps.length - 1);
        steps[index].scrollIntoView({block: 'nearest', inline: 'center'});
        if (focus) {
            steps[index].focus();
        }
    };

    stepper.addEventListener('click', (e) => {
        const step = e.target.closest('.format-letstudy__step');
        if (step) {
            show(steps.indexOf(step), false);
            return;
        }
        const current = steps.findIndex((s) => s.getAttribute('aria-selected') === 'true');
        if (e.target.closest('[data-action="letstudy-step-prev"]')) {
            show(current - 1, false);
            stepper.scrollIntoView({block: 'start', behavior: 'smooth'});
        } else if (e.target.closest('[data-action="letstudy-step-next"]')) {
            show(current + 1, false);
            stepper.scrollIntoView({block: 'start', behavior: 'smooth'});
        }
    });

    stepper.addEventListener('keydown', (e) => {
        const step = e.target.closest('.format-letstudy__step');
        if (!step) {
            return;
        }
        const index = steps.indexOf(step);
        const keys = {ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: steps.length - 1};
        if (e.key in keys) {
            e.preventDefault();
            show(keys[e.key], true);
        }
    });

    // Open the step of a section link (#section-N), otherwise the step chosen by the server.
    const match = window.location.hash.match(/^#section-(\d+)$/);
    const fromhash = match ? steps.findIndex((s) => s.dataset.target === match[1]) : -1;
    const initial = fromhash >= 0 ? fromhash : steps.findIndex((s) => s.getAttribute('aria-selected') === 'true');
    show(Math.max(initial, 0), false);
};

/**
 * Initialize the accordion layout: expand / collapse all and opening the section of the URL anchor.
 *
 * @param {HTMLElement} container The format container element.
 */
const initAccordion = (container) => {
    const accordion = container.querySelector('[data-region="letstudy-accordion"]');
    if (!accordion) {
        return;
    }
    const items = Array.from(accordion.querySelectorAll('.format-letstudy__acc-item'));
    accordion.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="letstudy-expandall"]')) {
            items.forEach((item) => {
                item.open = true;
            });
        } else if (e.target.closest('[data-action="letstudy-collapseall"]')) {
            items.forEach((item) => {
                item.open = false;
            });
        }
    });
    const match = window.location.hash.match(/^#section-(\d+)$/);
    if (match) {
        const item = accordion.querySelector('#section-' + match[1]);
        if (item) {
            item.open = true;
            item.scrollIntoView({block: 'start'});
        }
    }
};

/** @var {number} Circumference of the circular progress ring (radius 36), same value as the server. */
const CIRCUMFERENCE = 226.19;

/** @var {boolean} Whether the document level listeners were already added. */
let listenersAdded = false;

/**
 * Parse a JSON data attribute.
 *
 * @param {HTMLElement|null} element
 * @param {string} name the dataset key
 * @return {Object|null}
 */
const readJson = (element, name) => {
    if (!element || !element.dataset[name]) {
        return null;
    }
    try {
        return JSON.parse(element.dataset[name]);
    } catch (e) {
        return null;
    }
};

/**
 * Set the text of all elements matching the selector.
 *
 * @param {HTMLElement} root
 * @param {string} selector
 * @param {string} text
 */
const setText = (root, selector, text) => {
    root.querySelectorAll(selector).forEach((el) => {
        el.textContent = text;
    });
};

/**
 * Update every progress indicator of one section.
 *
 * @param {HTMLElement} container The format container element.
 * @param {number} sectionNum
 * @param {number} percentage
 */
const renderSectionProgress = (container, sectionNum, percentage) => {
    const label = percentage + '%';
    const offset = String(Math.round(CIRCUMFERENCE * (100 - percentage)) / 100);
    container.querySelectorAll('[data-sectionnum="' + sectionNum + '"]').forEach((section) => {
        section.querySelectorAll('.format-letstudy__progress-bar-fill').forEach((fill) => {
            fill.style.width = label;
        });
        section.querySelectorAll('.format-letstudy__progress-fill').forEach((circle) => {
            circle.setAttribute('stroke-dashoffset', offset);
        });
        setText(section, '.format-letstudy__progress-label', label);
        setText(section, '.format-letstudy__progress-text', label);
        setText(section, '.format-letstudy__timeline-badge', label);
        setText(section, '.format-letstudy__card-back-progress', label);
    });
    setText(container, '.format-letstudy__tab[data-target="' + sectionNum + '"] .format-letstudy__tab-badge', label);
};

/**
 * Initialize the live progress updates.
 *
 * The server renders the completion state of every tracked activity in data-progress.
 * When the student toggles a manual completion, core dispatches an event with the new
 * state; the section percentages are recalculated from that data, so activities with
 * automatic completion are counted too.
 *
 * @param {HTMLElement} container The format container element.
 */
const initProgress = (container) => {
    const states = readJson(container, 'progress');
    if (!states) {
        return;
    }
    document.addEventListener(CourseEvents.manualCompletionToggled, (e) => {
        const detail = e.detail || {};
        const cm = states[detail.cmid];
        if (!cm) {
            return;
        }
        // Completing an activity can unlock other activities or sections: reload to show them.
        if (detail.withAvailability === '1' || detail.withAvailability === true) {
            window.location.reload();
            return;
        }
        cm.c = detail.completed ? 1 : 0;
        let total = 0;
        let completed = 0;
        Object.values(states).forEach((item) => {
            if (item.s === cm.s) {
                total++;
                completed += item.c;
            }
        });
        renderSectionProgress(container, cm.s, total ? Math.round(completed * 100 / total) : 0);
    });
};

/**
 * Initialize activity-level Kanban on single section pages.
 *
 * Moves the activity elements from the standard list into the kanban columns, using the
 * completion states calculated on the server (data-states on the board).
 *
 * @param {HTMLElement} container The format container element.
 */
const initActivityKanban = (container) => {
    const kanbanBoard = container.querySelector('[data-region="letstudy-activity-kanban"]');
    if (!kanbanBoard) {
        return;
    }
    const states = readJson(kanbanBoard, 'states') || {};
    const columns = {
        pending: kanbanBoard.querySelector('[data-kanban-col="pending"]'),
        inprogress: kanbanBoard.querySelector('[data-kanban-col="inprogress"]'),
        complete: kanbanBoard.querySelector('[data-kanban-col="complete"]'),
    };
    if (!columns.pending || !columns.inprogress || !columns.complete) {
        return;
    }

    /**
     * Find the activities of the section (including the ones already moved into the board).
     *
     * @return {HTMLElement[]}
     */
    const findActivities = () => Array.from(container.querySelectorAll(
        '.format-letstudy__sections--single li.activity[data-id], ' +
        '[data-region="letstudy-activity-kanban"] li.activity[data-id]'
    )).filter((activity) => !activity.parentElement.closest('li.activity'));

    /**
     * Sort the activities into the kanban columns.
     */
    const sortActivities = () => {
        const counts = {pending: 0, inprogress: 0, complete: 0};
        findActivities().forEach((activity) => {
            const state = columns[states[activity.dataset.id]] ? states[activity.dataset.id] : 'pending';
            let card = activity.closest('.format-letstudy__kanban-activity-card');
            if (!card) {
                card = document.createElement('div');
                card.className = 'format-letstudy__kanban-activity-card format-letstudy__kanban-card';
                activity.parentNode.insertBefore(card, activity);
                card.appendChild(activity);
            }
            card.classList.remove(
                'format-letstudy__kanban-activity-card--pending',
                'format-letstudy__kanban-activity-card--inprogress',
                'format-letstudy__kanban-activity-card--complete'
            );
            card.classList.add('format-letstudy__kanban-activity-card--' + state);
            columns[state].appendChild(card);
            counts[state]++;
        });
        Object.keys(counts).forEach((state) => {
            setText(kanbanBoard, '[data-kanban-count="' + state + '"]', String(counts[state]));
        });
    };

    /**
     * Sort the activities and hide the now empty standard list.
     */
    const setup = () => {
        sortActivities();
        container.querySelectorAll('.format-letstudy__sections--single [data-for="cmlist"]').forEach((list) => {
            if (!list.closest('[data-region="letstudy-activity-kanban"]')) {
                list.style.display = 'none';
            }
        });
        document.addEventListener(CourseEvents.manualCompletionToggled, (e) => {
            const detail = e.detail || {};
            if (!detail.cmid) {
                return;
            }
            states[detail.cmid] = detail.completed ? 'complete' : 'pending';
            sortActivities();
        });
    };

    if (findActivities().length > 0) {
        setup();
        return;
    }

    // The activities are not in the page yet (rendered by the reactive editor): wait for them.
    const sectionList = container.querySelector('.format-letstudy__sections--single');
    if (!sectionList) {
        return;
    }
    const observer = new MutationObserver(() => {
        if (findActivities().length > 0) {
            observer.disconnect();
            setup();
        }
    });
    observer.observe(sectionList, {childList: true, subtree: true});
    // Stop waiting after 10 seconds (empty section).
    setTimeout(() => observer.disconnect(), 10000);
};

/**
 * Initialize the Letstudy course format.
 *
 * @param {string} layout The section layout name passed from PHP.
 */
export const init = (layout) => {
    // Ensure DOM is ready.
    const run = () => {
        // The body also has the format-letstudy class (added by Moodle): select the format container.
        const container = document.querySelector('div.format-letstudy[data-layout]');
        if (!container) {
            return;
        }

        // Use PHP-provided layout, fallback to data-attribute, fallback to class detection.
        const activeLayout = layout
            || container.dataset.layout
            || (container.className.match(/format-letstudy--([a-z]+)\b/) || [])[1]
            || 'cards';

        if (!listenersAdded) {
            if (activeLayout === 'tabs') {
                initTabs(container);
            } else if (activeLayout === 'stepper') {
                initStepper(container);
            } else if (activeLayout === 'accordion') {
                initAccordion(container);
            }
        }

        // The format JS is required once per rendered content; add the listeners only once.
        if (listenersAdded) {
            return;
        }
        listenersAdded = true;

        // Activity-level Kanban on single section pages.
        // Always call - the function self-checks for the kanban board element.
        initActivityKanban(container);

        // Update the section progress when a manual completion is toggled.
        initProgress(container);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
};
