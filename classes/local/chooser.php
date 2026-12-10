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

namespace block_dash\local;

use block_dash\gallery\feature_item;
use block_dash\gallery\gallery;
use block_dash\gallery\item;

/**
 * The feature chooser of a new Dash block: what may be added, for which kind of page, and what the user starred.
 *
 * The chooser lists the gallery items and every data source, widget and custom feature that has no ready-made
 * setup, as feature items. Its suggestions depend on the kind of page, the place, which admins can set.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chooser {
    /** Kinds of pages with their own suggestions. */
    public const PLACES = ['frontpage', 'dashboard', 'course', 'profile', 'category'];

    /** A page of none of the places. */
    public const PLACE_OTHER = 'other';

    /** What features are for, the chooser's purpose filters. */
    public const PURPOSES = ['courses', 'tasks', 'people', 'progress', 'reports'];

    /** Kinds of items, the chooser's kind filters. */
    public const KINDS = ['ready', 'build', 'content', 'saved'];

    /** Number of suggestions in a new block. */
    public const SUGGESTIONS = 4;

    /** Item type of starred items in core_favourites. */
    public const FAVOURITE_TYPE = 'feature';

    /**
     * Purposes and places of the features Dash knows, by item shortname or data source identifier.
     *
     * Features not listed have no purpose and fit every place.
     */
    protected const METADATA = [
        'block_dash\local\widget\mylearning\mylearning_widget' => [['courses', 'progress'], ['dashboard', 'category']],
        'block_dash\local\widget\continuelearning\continuelearning_widget' => [['courses'], ['dashboard']],
        'block_dash\local\widget\duesoon\duesoon_widget' => [['tasks'], ['dashboard', 'course']],
        'block_dash\local\widget\announcements\announcements_widget' => [[], ['dashboard', 'frontpage', 'course']],
        'block_dash\local\widget\courseteam\courseteam_widget' => [['people'], ['course']],
        'block_dash\local\widget\coursemeta\coursemeta_widget' => [['courses'], ['course']],
        'block_dash\local\widget\whatsnew\whatsnew_widget' => [['courses'], ['dashboard', 'course']],
        'block_dash\local\widget\courseprogress\courseprogress_widget' => [['progress'], ['course']],
        'block_dash\local\widget\tograde\tograde_widget' => [['tasks'], ['dashboard', 'course']],
        'block_dash\local\widget\certificates\certificates_widget' => [['progress'], ['dashboard', 'profile']],
        'block_dash\local\widget\contacts\contacts_widget' => [['people'], ['dashboard', 'profile']],
        'block_dash\local\widget\groups\groups_widget' => [['people'], ['dashboard', 'course']],
        'block_dash\local\data_source\users_data_source' => [['people', 'reports'], []],
        'block_dash:participants' => [['people'], ['course']],
        'local_dash:course-catalog' => [['courses'], ['frontpage', 'category']],
        'local_dash:course-list' => [['courses'], ['frontpage', 'category']],
        'dash:courses' => [['courses', 'reports'], ['frontpage', 'category']],
        'dash:categories' => [['courses'], ['frontpage', 'category']],
        'dash:activities' => [['courses', 'reports'], ['course']],
        'dash:activity_completion' => [['progress', 'reports'], ['course']],
        'dash:badges' => [['progress'], ['profile', 'dashboard']],
        'dash:calendar_events' => [['tasks'], ['dashboard', 'course']],
        'dash:certificates' => [['progress'], ['profile', 'dashboard']],
        'dash:course_completions' => [['progress', 'reports'], ['profile', 'dashboard']],
        'dash:logstore' => [['reports'], []],
        'dash:roleassignments' => [['people', 'reports'], []],
        'dashaddon_course_sections\widget\sections_widget' => [['courses', 'progress'], ['course']],
        'dashaddon_course_completions\widget\completion_widget' => [['progress'], ['profile', 'dashboard']],
        'dashaddon_course_enrols\widget\enrolments_widget' => [['people', 'reports'], ['course']],
        'dashaddon_myprofile\widget\myprofile_widget' => [['people'], ['profile', 'dashboard']],
        'dashaddon_activitycompletion\widget\activitycompletion_widget' => [['progress', 'reports'], ['course']],
        'dashaddon_skill_graph\widget\competency_widget' => [['progress'], ['profile', 'course']],
        'dashaddon_skill_graph\widget\competency_progress_widget' => [['progress'], ['profile', 'course']],
        'dashaddon_dashboard\local\block_dash\dashboard_data_source' => [[], ['dashboard']],
        'local_learningpaths\widget\learningpath_widget' => [['progress', 'courses'], ['dashboard', 'category']],
        'skilladdon_progress\widget\progress_widget' => [['progress'], ['profile', 'dashboard']],
        'skilladdon_levelvisuals\widget\levelvisuals_widget' => [['progress'], ['profile', 'dashboard']],
        'composeaddon_hero\widget\hero_widget' => [[], ['frontpage', 'category']],
        'composeaddon_tiles\widget\tiles_widget' => [[], ['frontpage', 'category']],
        'composeaddon_slider\widget\slider_widget' => [[], ['frontpage']],
        'composeaddon_accordion\widget\accordion_widget' => [[], ['frontpage', 'course']],
        'composeaddon_footer\widget\footer_widget' => [[], ['frontpage']],
        'dashaddon_content\local\block_dash\content_customtype' => [[], ['course', 'frontpage']],
    ];

    /** Suggestions of each place when the admin hasn't chosen any; those that aren't installed are left out. */
    public const DEFAULT_RECOMMENDED = [
        'frontpage' => [
            'local_dash:course-catalog',
            'feature:composeaddon_hero\widget\hero_widget',
            'feature:composeaddon_tiles\widget\tiles_widget',
            'block_dash:announcements',
            'local_dash:course-list',
        ],
        'dashboard' => [
            'block_dash:my-learning',
            'block_dash:continue-learning',
            'block_dash:due-soon',
            'block_dash:announcements',
            'block_dash:to-grade',
        ],
        'course' => [
            'block_dash:course-team',
            'block_dash:course-progress',
            'block_dash:due-soon',
            'feature:dashaddon_course_sections\widget\sections_widget',
            'block_dash:announcements',
        ],
        'profile' => [
            'feature:dashaddon_myprofile\widget\myprofile_widget',
            'feature:dashaddon_course_completions\widget\completion_widget',
            'feature:dash:badges',
            'feature:skilladdon_progress\widget\progress_widget',
            'block_dash:my-learning',
        ],
        'category' => [
            'local_dash:course-catalog',
            'local_dash:course-list',
            'feature:dash:categories',
            'block_dash:my-learning',
        ],
    ];

    /** Products of components, by component or the start of its name. Others are products of their own. */
    protected const PRODUCTS = [
        'block_dash' => 'basic',
        'local_dash' => 'pro',
        'dashaddon_' => 'pro',
        'local_learningpaths' => 'learningpaths',
        'local_dashcompose' => 'compose',
        'composeaddon_' => 'compose',
        'tool_skills' => 'skills',
        'skilladdon_' => 'skills',
    ];

    /**
     * The kind of page a block is shown on.
     *
     * @param \moodle_page $page
     * @return string One of PLACES, or PLACE_OTHER.
     */
    public static function get_place(\moodle_page $page): string {
        $pagetype = (string) $page->pagetype;
        if ($pagetype === 'site-index') {
            return 'frontpage';
        }
        if ($pagetype === 'my-index' || strpos($pagetype, 'dashaddon-dashboard-') === 0) {
            return 'dashboard';
        }
        if ($pagetype === 'user-profile') {
            return 'profile';
        }
        if ($pagetype === 'course-index-category') {
            return 'category';
        }
        // A course's pages, and pages of its own such as its enrolment page, as DASH-1378 finds the course.
        if (strpos($pagetype, 'course-view-') === 0 || (!empty($page->course->id) && $page->course->id != SITEID)) {
            return 'course';
        }
        return self::PLACE_OTHER;
    }

    /**
     * Everything the current user may add to a block in a context, as gallery items.
     *
     * A widget with a ready-made setup is offered once, by that setup. Data sources are always offered, as starting
     * points of their own. Features the admin hid are left out.
     *
     * @param \context $context Context of the block.
     * @param bool $leaveouthidden Leave out the items the admin hid; false for the admin's settings.
     * @return item[] Keyed by shortname, sorted by name.
     */
    public static function get_items(\context $context, bool $leaveouthidden = true): array {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/dash/lib.php');

        $items = gallery::get_usable_items($context);
        // Widgets with a shipped setup are offered by it, and not at all when the admin hid it.
        $covered = [];
        foreach (gallery::get_items() as $item) {
            if ($item->is_shipped()) {
                $covered[$item->get_data_source()] = true;
            }
        }
        foreach (array_keys(block_dash_choosable_data_source_options($context)) as $identifier) {
            $feature = feature_item::create($identifier);
            if (!$feature || ($feature->get_type() === 'widget' && isset($covered[$feature->get_identifier()]))) {
                continue;
            }
            $items[$feature->get_shortname()] = $feature;
        }

        $hidden = $leaveouthidden ? self::get_hidden() : [];
        $items = array_filter($items, fn(item $item) => !in_array($item->get_shortname(), $hidden, true));
        \core_collator::asort_objects_by_method($items, 'get_name');
        return $items;
    }

    /**
     * One item the current user may add to a block in a context: a gallery item or a feature item.
     *
     * @param string $shortname
     * @param \context $context Context of the block.
     * @return item|null Null when there's no such item, or the user may not use it.
     */
    public static function get_item(string $shortname, \context $context): ?item {
        if (in_array($shortname, self::get_hidden(), true)) {
            return null;
        }
        $item = feature_item::from_shortname($shortname) ?? gallery::get_item($shortname);
        return $item && $item->can_use($context) ? $item : null;
    }

    /**
     * Shortnames of the items suggested for a place, as the admin chose them or Dash's defaults.
     *
     * @param string $place
     * @return string[] In order; items that aren't installed are still in it.
     */
    public static function get_recommended(string $place): array {
        if (!in_array($place, self::PLACES, true)) {
            return [];
        }
        $setting = get_config('block_dash', 'chooserrecommended_' . $place);
        if ($setting === false) {
            return self::DEFAULT_RECOMMENDED[$place];
        }
        return array_values(array_filter(explode(',', $setting)));
    }

    /**
     * The first suggestions for a place among items.
     *
     * @param string $place
     * @param item[] $items Keyed by shortname, see get_items().
     * @return item[] At most SUGGESTIONS, keyed by shortname, in the order of the recommendations.
     */
    public static function get_suggestions(string $place, array $items): array {
        $suggestions = [];
        foreach (self::get_recommended($place) as $shortname) {
            if (isset($items[$shortname])) {
                $suggestions[$shortname] = $items[$shortname];
            }
        }
        return array_slice($suggestions, 0, self::SUGGESTIONS, true);
    }

    /**
     * Shortnames of the items the admin hid from the chooser.
     *
     * @return string[]
     */
    public static function get_hidden(): array {
        return array_values(array_filter(explode(',', (string) get_config('block_dash', 'chooserhidden'))));
    }

    /**
     * What an item is: a ready-made setup or widget, a data source to build on, page content, or a setup saved on the
     * site.
     *
     * @param item $item
     * @return string One of KINDS.
     */
    public static function get_kind(item $item): string {
        if ($item instanceof feature_item) {
            if ($item->get_type() === 'custom' || self::get_product($item) === 'compose') {
                return 'content';
            }
            return $item->get_type() === 'widget' ? 'ready' : 'build';
        }
        if (!$item->is_shipped()) {
            return 'saved';
        }
        return self::get_product($item) === 'compose' ? 'content' : 'ready';
    }

    /**
     * The product an item's feature belongs to.
     *
     * @param item $item
     * @return string 'basic', 'pro', 'learningpaths', 'compose', 'skills', or the component of another plugin.
     */
    public static function get_product(item $item): string {
        $component = feature_item::get_component($item->get_data_source());
        foreach (self::PRODUCTS as $prefix => $product) {
            if ($component === $prefix || (substr($prefix, -1) === '_' && strpos($component, $prefix) === 0)) {
                return $product;
            }
        }
        return $component;
    }

    /**
     * Name of a product, for its badge.
     *
     * @param string $product See get_product().
     * @return string
     */
    public static function get_product_name(string $product): string {
        if (get_string_manager()->string_exists('product:' . $product, 'block_dash')) {
            return get_string('product:' . $product, 'block_dash');
        }
        return get_string_manager()->string_exists('pluginname', $product) ? get_string('pluginname', $product) : $product;
    }

    /**
     * Purposes and places of an item, by its shortname or its data source.
     *
     * @param item $item
     * @return array [purposes, places]; no places means every place.
     */
    public static function get_metadata(item $item): array {
        return self::METADATA[$item->get_shortname()] ?? self::METADATA[$item->get_data_source()] ?? [[], []];
    }

    /**
     * Item id of an item in core_favourites, which takes numbers only.
     *
     * @param string $shortname
     * @return int
     */
    protected static function get_favourite_id(string $shortname): int {
        return (int) sprintf('%u', crc32($shortname));
    }

    /**
     * The favourites service of the current user.
     *
     * @return \core_favourites\local\service\user_favourite_service
     */
    protected static function get_favourites() {
        global $USER;
        return \core_favourites\service_factory::get_service_for_user_context(\context_user::instance($USER->id));
    }

    /**
     * Shortnames among items that the current user starred.
     *
     * @param item[] $items Keyed by shortname.
     * @return string[]
     */
    public static function get_starred(array $items): array {
        $ids = [];
        foreach (self::get_favourites()->find_favourites_by_type('block_dash', self::FAVOURITE_TYPE) as $favourite) {
            $ids[$favourite->itemid] = true;
        }
        return array_values(array_filter(array_keys($items), fn($shortname) => isset($ids[self::get_favourite_id($shortname)])));
    }

    /**
     * Star or unstar an item for the current user.
     *
     * @param string $shortname
     * @param bool $starred
     */
    public static function set_starred(string $shortname, bool $starred): void {
        $service = self::get_favourites();
        $id = self::get_favourite_id($shortname);
        $context = \context_system::instance();
        $exists = $service->favourite_exists('block_dash', self::FAVOURITE_TYPE, $id, $context);
        if ($starred && !$exists) {
            $service->create_favourite('block_dash', self::FAVOURITE_TYPE, $id, $context);
        } else if (!$starred && $exists) {
            $service->delete_favourite('block_dash', self::FAVOURITE_TYPE, $id, $context);
        }
    }

    /**
     * Items for the chooser's template and web service, with what the chooser filters and sorts by.
     *
     * @param item[] $items Keyed by shortname, see get_items().
     * @param string $place
     * @return array
     */
    public static function export_items(array $items, string $place): array {
        $recommended = array_flip(self::get_recommended($place));
        $starred = array_flip(self::get_starred(array_combine(
            array_map(fn(item $item) => $item->get_shortname(), $items),
            $items
        )));
        $exported = [];
        foreach ($items as $item) {
            $shortname = $item->get_shortname();
            [$purposes, $places] = self::get_metadata($item);
            $product = self::get_product($item);
            $preview = $item->get_preview_url();
            $exported[] = [
                'shortname' => $shortname,
                'name' => $item->get_name(),
                'description' => $item->get_description(),
                'source' => $item->get_source_name(),
                'previewurl' => $preview ? $preview->out(false) : '',
                'kind' => self::get_kind($item),
                'product' => $product,
                'productname' => $product === 'basic' ? '' : self::get_product_name($product),
                'purposes' => implode(' ', $purposes),
                'thispage' => isset($recommended[$shortname]) || !$places || in_array($place, $places, true),
                'recommended' => isset($recommended[$shortname]) ? $recommended[$shortname] + 1 : 0,
                'starred' => isset($starred[$shortname]),
                'kindname' => get_string('chooserkind:' . self::get_kind($item), 'block_dash'),
            ];
        }
        // Starred first, then the page's suggestions in their order, then what fits the page; by name within each.
        $rank = fn(array $e) => [$e['starred'] ? 0 : 1, $e['recommended'] ?: PHP_INT_MAX, $e['thispage'] ? 0 : 1];
        $name = fn(array $e) => \core_text::strtolower($e['name']);
        usort($exported, fn($a, $b) => $rank($a) <=> $rank($b) ?: $name($a) <=> $name($b));
        return $exported;
    }
}
