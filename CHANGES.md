# Changelog

## v2.2.0 (2026-11-13)

### Added
- Nine new layouts: Accordion, Step by step, Dashboard (with "Continue" to the next activity), Weekly
  planner, Masonry cards, Mind map, Knowledge tree, Game levels (stars per section) and Space journey.
- Visual layout picker with a thumbnail for every layout in the course settings.
- Support for Moodle 5.1, 5.2 and 5.3 (supported range is now 4.5 to 5.3).
- Restricted sections show a lock badge and the access conditions, and are no longer links
  (opening them only redirected back to the course with an error).
- The highlighted section is marked as "Current" in every layout.
- Sections hidden from students are marked for teachers.
- Backup and restore (including course duplication and import) now keep the uploaded section images.
- PHPUnit tests and GitLab CI on Moodle 4.5 to 5.3 with PostgreSQL and MariaDB.

### Security
- The icon picker of the section settings inserted the stored icon value as HTML, so a value saved by
  one editing teacher could run a script in the browser of anyone who opened the section settings.
  The preview now only sets a class name, and an upgrade step cleans the values stored by older versions.

### Fixed
- Moodle 4.5.0 to 4.5.6 and 5.0.0 to 5.0.2: editing the course stopped with a JavaScript error, so
  the action menus, drag-and-drop and the other editing tools did not work. These versions send an
  empty section return value to the course editor; the format now passes null, as later versions do.
- Moodle 4.5: the course editor did not start on the course and section pages ("Reactive components
  needs a main DOM element"), because Moodle 4.5 expects the id of the page element and the format
  passed the CSS selector that Moodle 5.0 and later use. The format now passes what each version expects.
- Metro Tiles ignored the custom section colour on four of every six tiles.
- The site-wide defaults (layout, columns, colours, animation and progress) were ignored for new courses.
- Live progress update after a manual completion never ran, because the script selected the page body
  (which has the same CSS class) instead of the format container. It also counted only manual
  activities, so sections with automatic completion would show a wrong percentage. It now uses the
  completion data from the server and the core completion event, without timers, and reloads the page
  when the completion can unlock other content.
- Section progress counted activities the student cannot access, so a section could never reach 100%.
  Completion now follows the core rules, including activities that require a passing grade.
- The "In progress" column of the activity Kanban board on section pages was always empty. Activities
  with some completion conditions met (for example viewed but not submitted) are now in progress.
- Colours, icons and image URLs are validated when saved and cleaned when displayed, so they cannot
  inject CSS into the page.
- Uploaded section images are deleted with their section.
- Fewer database queries on the course page: one query for all section images and no query per subsection.
- Moodle 5.1: no PHP warning in the new course form after the removal of the maxsections setting.
- Moodle 5.2: no deprecation notices when highlighting a section (course_set_marker() replaced).
- Moodle 5.3: section page URLs follow the new pagesectionid option, so returning from an activity
  goes back to the right section page.
- The list layout arrow link has an accessible name.
- Moodle 5.1 and later: the hidden sections option uses the new choice list instead of a deprecated help string.
- Locked sections no longer show a misleading "0 activities".
- Teachers and administrators no longer see 0% progress everywhere: progress is shown only to users
  whose completion is tracked.
- The "Course layout" setting, which has no effect in this format, is no longer shown in the course form.

## v2.1.3 (2026-03-21)

### Fixed
- Completion progress not showing for sections containing subsections (delegated sections).
- Activity count not including activities inside subsections.
- Subsection modules themselves are now excluded from progress and activity counts.

## v2.1.2 (2026-03-05)

### Fixed
- Section page editing: bulk actions, drag-and-drop, and action menus now work on section.php.
- Double JS initialisation on section pages causing reactive editor conflicts.
- "Add section" button hidden on single section pages (non-functional context).

### Changed
- Renamed "LetStudy" to "Letstudy" and "Course Formats" to "Course Format" across all files.
- Fixed all PHP, CSS, and JS coding style issues reported by Moodle code prechecks.
- Restored section.php URLs for course index navigation links.
- Updated version and release metadata.

## v2.1.1 (2026-02-21)

### Fixed
- Map Journey layout: sections invisible when animations enabled (missing CSS class qualifier).
- Map animation staggered delays offset corrected for proper nth-child indexing.
- Consistent animation fill mode (`both`) across all layouts.

### Changed
- Lowered minimum Moodle requirement from 5.0 to 4.5 for wider compatibility.
- Updated version metadata and release number.

## v2.1.0 (2026-02-21)

### Fixed
- Metro Tiles and Map Journey: `ls-bounceIn` animation name mismatch corrected to `ls-bounce`.
- Added `-webkit-backdrop-filter` vendor prefix for Safari compatibility on Metro Tiles.
- Added missing `defined('MOODLE_INTERNAL')` guards in db/upgrade.php and language files.
- Tab ARIA accessibility: added `id`, `tabindex`, `aria-controls`, `aria-labelledby` attributes.

### Changed
- Replaced all hardcoded success colours (#43a047) with CSS custom properties
  (`--ls-success`, `--ls-success-light`, `--ls-success-dark`).
- Icon picker now uses Moodle `core/str` module for translatable strings.
- Removed unused CSS (`.format-letstudy__branding`, `.format-letstudy__path-connector`).
- Added `$plugin->supported` version range to version.php.
- Updated plugin name to "Letstudy Course Format".

### Added
- Icon picker internationalisation strings (title, search, browse) in English and Greek.

## v2.0.0 (2026-02-20)

### Added
- 10 visual layout views: Cards, Tabs, List, Timeline, Learning Path, Kanban Board,
  Metro Tiles, Map Journey, 3D Bookshelf, Polaroid Wall.
- Per-course brand and secondary colour customisation with colour picker.
- Per-section icon picker (FontAwesome) with visual browser.
- Per-section colour overrides and background images.
- Section progress tracking (circular and linear indicators).
- Real-time progress updates without page reload.
- Four entrance animation styles (Fade, Slide, Zoom, Bounce).
- Kanban auto-sorting based on student completion progress.
- Activity-level Kanban on single section pages.
- Full reactive course editor (drag-and-drop) support.
- Backup and restore support.
- Privacy API null provider implementation.
- English and Greek translations.

## v1.0.0 (2026-02-18)

### Added
- Initial release with Cards layout.
- Basic section progress tracking.
- Brand colour customisation.
