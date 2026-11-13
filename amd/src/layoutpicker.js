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
 * Visual layout picker for the course settings form.
 *
 * Shows every layout as a small schematic thumbnail. The original select stays in the form
 * (hidden), so the form submission and the conditional fields keep working.
 *
 * @module     format_letstudy/layoutpicker
 * @copyright  2026 Letstudy Group
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {Object} Schematic drawing of each layout, inside a 120 x 80 view box. */
const THUMBNAILS = {
    cards: [
        '<rect x="6" y="8" width="33" height="28" rx="4"/>',
        '<rect x="44" y="8" width="33" height="28" rx="4"/>',
        '<rect x="82" y="8" width="33" height="28" rx="4"/>',
        '<rect x="6" y="44" width="33" height="28" rx="4"/>',
        '<rect x="44" y="44" width="33" height="28" rx="4"/>',
        '<rect x="82" y="44" width="33" height="28" rx="4" opacity=".4"/>',
    ].join(''),
    tabs: [
        '<rect x="6" y="8" width="24" height="10" rx="3"/>',
        '<rect x="33" y="8" width="24" height="10" rx="3" opacity=".4"/>',
        '<rect x="60" y="8" width="24" height="10" rx="3" opacity=".4"/>',
        '<rect x="6" y="22" width="108" height="50" rx="4" opacity=".55"/>',
    ].join(''),
    list: [
        '<circle cx="14" cy="15" r="6"/>',
        '<rect x="25" y="11" width="88" height="8" rx="3" opacity=".55"/>',
        '<circle cx="14" cy="34" r="6"/>',
        '<rect x="25" y="30" width="88" height="8" rx="3" opacity=".55"/>',
        '<circle cx="14" cy="53" r="6"/>',
        '<rect x="25" y="49" width="88" height="8" rx="3" opacity=".55"/>',
        '<circle cx="14" cy="70" r="5" opacity=".4"/>',
        '<rect x="25" y="67" width="60" height="6" rx="3" opacity=".3"/>',
    ].join(''),
    timeline: [
        '<rect x="18" y="6" width="3" height="68" opacity=".4"/>',
        '<circle cx="19.5" cy="14" r="5"/>',
        '<rect x="30" y="9" width="80" height="12" rx="3" opacity=".55"/>',
        '<circle cx="19.5" cy="40" r="5"/>',
        '<rect x="30" y="35" width="80" height="12" rx="3" opacity=".55"/>',
        '<circle cx="19.5" cy="66" r="5"/>',
        '<rect x="30" y="61" width="80" height="12" rx="3" opacity=".55"/>',
    ].join(''),
    path: [
        '<path d="M20 14 L60 40 L100 14 M60 40 L20 66" stroke="currentColor" stroke-width="3" fill="none"',
        ' opacity=".4"/>',
        '<circle cx="20" cy="14" r="8"/>',
        '<circle cx="60" cy="40" r="8"/>',
        '<circle cx="100" cy="14" r="8" opacity=".6"/>',
        '<circle cx="20" cy="66" r="8" opacity=".4"/>',
    ].join(''),
    kanban: [
        '<rect x="6" y="6" width="34" height="68" rx="4" opacity=".2"/>',
        '<rect x="43" y="6" width="34" height="68" rx="4" opacity=".2"/>',
        '<rect x="80" y="6" width="34" height="68" rx="4" opacity=".2"/>',
        '<rect x="10" y="12" width="26" height="14" rx="3"/>',
        '<rect x="10" y="30" width="26" height="14" rx="3"/>',
        '<rect x="47" y="12" width="26" height="14" rx="3"/>',
        '<rect x="84" y="12" width="26" height="14" rx="3" opacity=".6"/>',
    ].join(''),
    metro: [
        '<rect x="6" y="6" width="50" height="50" rx="3"/>',
        '<rect x="60" y="6" width="24" height="24" rx="3" opacity=".6"/>',
        '<rect x="88" y="6" width="26" height="24" rx="3" opacity=".8"/>',
        '<rect x="60" y="34" width="54" height="22" rx="3" opacity=".5"/>',
        '<rect x="6" y="60" width="24" height="14" rx="3" opacity=".7"/>',
        '<rect x="34" y="60" width="80" height="14" rx="3" opacity=".4"/>',
    ].join(''),
    map: [
        '<path d="M10 70 C40 70 30 40 60 40 S80 10 110 10" stroke="currentColor" stroke-width="6"',
        ' fill="none" opacity=".3" stroke-dasharray="6 4"/>',
        '<circle cx="14" cy="70" r="6"/>',
        '<circle cx="60" cy="40" r="6"/>',
        '<circle cx="106" cy="10" r="6"/>',
    ].join(''),
    bookshelf: [
        '<rect x="14" y="14" width="12" height="52" rx="2"/>',
        '<rect x="29" y="20" width="12" height="46" rx="2" opacity=".6"/>',
        '<rect x="44" y="10" width="14" height="56" rx="2" opacity=".85"/>',
        '<rect x="61" y="18" width="12" height="48" rx="2" opacity=".5"/>',
        '<rect x="76" y="14" width="12" height="52" rx="2" opacity=".75"/>',
        '<rect x="8" y="66" width="104" height="6" rx="2" opacity=".4"/>',
    ].join(''),
    polaroid: [
        '<g transform="rotate(-6 30 38)">',
        '<rect x="12" y="14" width="36" height="44" rx="2" opacity=".3"/>',
        '<rect x="16" y="18" width="28" height="26" rx="1"/>',
        '</g>',
        '<g transform="rotate(5 85 38)">',
        '<rect x="66" y="14" width="36" height="44" rx="2" opacity=".3"/>',
        '<rect x="70" y="18" width="28" height="26" rx="1" opacity=".7"/>',
        '</g>',
    ].join(''),
    accordion: [
        '<rect x="6" y="6" width="108" height="12" rx="3"/>',
        '<rect x="6" y="22" width="108" height="12" rx="3"/>',
        '<rect x="12" y="37" width="96" height="16" rx="2" opacity=".25"/>',
        '<rect x="6" y="57" width="108" height="12" rx="3" opacity=".55"/>',
    ].join(''),
    stepper: [
        '<rect x="14" y="13" width="92" height="3" opacity=".4"/>',
        '<circle cx="16" cy="14.5" r="7"/>',
        '<circle cx="46" cy="14.5" r="7"/>',
        '<circle cx="76" cy="14.5" r="7" opacity=".5"/>',
        '<circle cx="104" cy="14.5" r="7" opacity=".3"/>',
        '<rect x="6" y="30" width="108" height="44" rx="4" opacity=".4"/>',
    ].join(''),
    dashboard: [
        '<rect x="6" y="6" width="108" height="30" rx="5"/>',
        '<circle cx="24" cy="21" r="10" fill="none" stroke="#fff" stroke-width="3"/>',
        '<rect x="42" y="15" width="40" height="5" rx="2" fill="#fff"/>',
        '<rect x="42" y="24" width="26" height="6" rx="3" fill="#fff"/>',
        '<rect x="6" y="42" width="52" height="14" rx="3" opacity=".5"/>',
        '<rect x="62" y="42" width="52" height="14" rx="3" opacity=".5"/>',
        '<rect x="6" y="60" width="52" height="14" rx="3" opacity=".5"/>',
    ].join(''),
    planner: [
        '<rect x="6" y="6" width="18" height="18" rx="3"/>',
        '<rect x="28" y="10" width="86" height="10" rx="3" opacity=".5"/>',
        '<rect x="6" y="30" width="18" height="18" rx="3"/>',
        '<rect x="28" y="34" width="86" height="10" rx="3" opacity=".5"/>',
        '<rect x="6" y="54" width="18" height="18" rx="3" opacity=".5"/>',
        '<rect x="28" y="58" width="86" height="10" rx="3" opacity=".3"/>',
    ].join(''),
    masonry: [
        '<rect x="6" y="6" width="34" height="30" rx="3"/>',
        '<rect x="6" y="40" width="34" height="34" rx="3" opacity=".5"/>',
        '<rect x="44" y="6" width="34" height="46" rx="3" opacity=".7"/>',
        '<rect x="44" y="56" width="34" height="18" rx="3" opacity=".4"/>',
        '<rect x="82" y="6" width="32" height="22" rx="3" opacity=".5"/>',
        '<rect x="82" y="32" width="32" height="42" rx="3"/>',
    ].join(''),
    mindmap: [
        '<g stroke="currentColor" stroke-width="2" opacity=".4">',
        '<line x1="60" y1="40" x2="20" y2="14"/>',
        '<line x1="60" y1="40" x2="100" y2="14"/>',
        '<line x1="60" y1="40" x2="16" y2="58"/>',
        '<line x1="60" y1="40" x2="104" y2="58"/>',
        '<line x1="60" y1="40" x2="60" y2="72"/>',
        '</g>',
        '<circle cx="60" cy="40" r="13"/>',
        '<rect x="8" y="9" width="24" height="10" rx="5" opacity=".7"/>',
        '<rect x="88" y="9" width="24" height="10" rx="5" opacity=".7"/>',
        '<rect x="4" y="53" width="24" height="10" rx="5" opacity=".7"/>',
        '<rect x="92" y="53" width="24" height="10" rx="5" opacity=".7"/>',
        '<rect x="48" y="67" width="24" height="10" rx="5" opacity=".7"/>',
    ].join(''),
    tree: [
        '<rect x="56" y="16" width="8" height="58" rx="3" opacity=".55"/>',
        '<rect x="34" y="57" width="22" height="3" opacity=".55"/>',
        '<rect x="64" y="41" width="22" height="3" opacity=".55"/>',
        '<rect x="34" y="25" width="22" height="3" opacity=".55"/>',
        '<circle cx="30" cy="58" r="7"/>',
        '<circle cx="90" cy="42" r="7" opacity=".75"/>',
        '<circle cx="30" cy="26" r="7" opacity=".4"/>',
        '<ellipse cx="60" cy="12" rx="16" ry="8" opacity=".35"/>',
    ].join(''),
    levels: [
        '<rect x="8" y="8" width="30" height="30" rx="7"/>',
        '<rect x="45" y="8" width="30" height="30" rx="7"/>',
        '<rect x="82" y="8" width="30" height="30" rx="7" opacity=".4"/>',
        '<rect x="8" y="44" width="30" height="30" rx="7" opacity=".4"/>',
        '<rect x="45" y="44" width="30" height="30" rx="7" opacity=".4"/>',
        '<rect x="82" y="44" width="30" height="30" rx="7" opacity=".4"/>',
        '<path d="M23 16 l2.6 5.3 5.9.9 -4.3 4.1 1 5.8 -5.2-2.7 -5.2 2.7 1-5.8 -4.3-4.1 5.9-.9z"',
        ' fill="#ffc107"/>',
    ].join(''),
    space: [
        '<rect x="0" y="0" width="120" height="80" rx="6" fill="#0b1026"/>',
        '<circle cx="26" cy="22" r="11" fill="#ff7043"/>',
        '<circle cx="66" cy="44" r="8" fill="#42a5f5"/>',
        '<circle cx="98" cy="62" r="12" fill="#ab47bc"/>',
        '<circle cx="12" cy="60" r="1.2" fill="#fff"/>',
        '<circle cx="50" cy="12" r="1.2" fill="#fff"/>',
        '<circle cx="104" cy="18" r="1.2" fill="#fff"/>',
        '<circle cx="84" cy="34" r="1" fill="#fff"/>',
    ].join(''),
};

/**
 * Build the picker next to the layout select of the course settings form.
 */
export const init = () => {
    const select = document.getElementById('id_sectionlayout');
    if (!select || select.dataset.letstudyPicker) {
        return;
    }
    select.dataset.letstudyPicker = '1';

    const picker = document.createElement('div');
    picker.className = 'format-letstudy-picker';
    picker.setAttribute('role', 'radiogroup');
    const label = document.querySelector('label[for="id_sectionlayout"]');
    if (label) {
        if (!label.id) {
            label.id = 'id_sectionlayout_label';
        }
        picker.setAttribute('aria-labelledby', label.id);
    }

    const buttons = Array.from(select.options).map((option) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'format-letstudy-picker__item';
        button.dataset.value = option.value;
        button.setAttribute('role', 'radio');

        const thumb = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        thumb.setAttribute('viewBox', '0 0 120 80');
        thumb.setAttribute('aria-hidden', 'true');
        thumb.setAttribute('focusable', 'false');
        thumb.setAttribute('class', 'format-letstudy-picker__thumb');
        // The drawings are constant strings of this module, never user data.
        thumb.innerHTML = THUMBNAILS[option.value] || THUMBNAILS.cards;

        const text = document.createElement('span');
        text.className = 'format-letstudy-picker__label';
        text.textContent = option.textContent;

        button.append(thumb, text);
        picker.appendChild(button);
        return button;
    });

    const sync = () => {
        buttons.forEach((button) => {
            const selected = (button.dataset.value === select.value);
            button.setAttribute('aria-checked', selected ? 'true' : 'false');
            button.tabIndex = selected ? 0 : -1;
        });
    };

    const choose = (button) => {
        select.value = button.dataset.value;
        select.dispatchEvent(new Event('change', {bubbles: true}));
        sync();
        button.focus();
    };

    picker.addEventListener('click', (e) => {
        const button = e.target.closest('.format-letstudy-picker__item');
        if (button) {
            choose(button);
        }
    });

    picker.addEventListener('keydown', (e) => {
        const index = buttons.indexOf(e.target.closest('.format-letstudy-picker__item'));
        if (index < 0) {
            return;
        }
        const moves = {ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1};
        if (e.key in moves) {
            e.preventDefault();
            choose(buttons[(index + moves[e.key] + buttons.length) % buttons.length]);
        }
    });

    select.addEventListener('change', sync);
    select.hidden = true;
    select.insertAdjacentElement('afterend', picker);
    sync();
};
