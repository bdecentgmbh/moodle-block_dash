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
 * Hidden Dash block holding a gallery item's setup and files.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\gallery;

use block_dash\gallery\item;
use block_dash\local\porter;

/**
 * Hidden Dash block holding a gallery item's setup and files.
 *
 * Widgets keep pictures in their own file areas of their block's context, and look them up there
 * or link to them. A gallery item rendered outside a block region has no block context of its
 * own, so each item gets a host block: a Dash block in the system context, on a page type no page
 * uses, into which the item is imported. Previews and embeds render with its context, so the
 * pictures are found and can be served.
 *
 * @package    block_dash
 */
class host_block {
    /** Page type of host blocks; no page has it, so they never show. */
    public const PAGETYPE = 'block-dash-gallery-host';

    /** Config key naming the item a host block holds. */
    public const ITEM_KEY = 'galleryitem';

    /** Config key holding a hash of the item's data, to notice changes. */
    public const HASH_KEY = 'galleryhash';

    /**
     * The host block of an item, created or refreshed when needed.
     *
     * @param item $item
     * @return \block_base
     */
    public static function get(item $item): \block_base {
        global $DB;

        $data = $item->get_data() ?? [];
        $hash = sha1(json_encode($data));

        // One host block per item, also when two requests are the first to need it.
        $factory = \core\lock\lock_config::get_lock_factory('block_dash_gallery');
        $lock = $factory->get_lock('host_' . self::key($item->get_shortname()), 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            return self::get_locked($item, $data, $hash);
        } finally {
            $lock->release();
        }
    }

    /**
     * The host block of an item, while its lock is held.
     *
     * @param item $item
     * @param array $data
     * @param string $hash
     * @return \block_base
     */
    private static function get_locked(item $item, array $data, string $hash): \block_base {
        global $DB;

        $instance = self::find($item->get_shortname());
        if (!$instance) {
            $now = time();
            $instance = (object) [
                'blockname' => 'dash',
                'parentcontextid' => \context_system::instance()->id,
                'showinsubcontexts' => 0,
                'requiredbytheme' => 0,
                'pagetypepattern' => self::PAGETYPE,
                'subpagepattern' => self::key($item->get_shortname()),
                'defaultregion' => 'gallery',
                'defaultweight' => 0,
                'configdata' => base64_encode(serialize((object) [self::ITEM_KEY => $item->get_shortname()])),
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $instance->id = $DB->insert_record('block_instances', $instance);
            \context_block::instance($instance->id);
        }

        $block = block_instance('dash', $instance);
        if (($block->config->{self::HASH_KEY} ?? '') !== $hash) {
            porter::import($block, $data);
            // Whoever views the item first refreshes it: what it shows mustn't depend on who that is.
            foreach (porter::EDITOR_KEYS as $key) {
                if (isset($block->config->{$key}['text'])) {
                    $block->config->{$key}['text'] = clean_text(
                        $block->config->{$key}['text'],
                        $block->config->{$key}['format'] ?? FORMAT_HTML
                    );
                }
            }
            // The host block is no block anyone sees, so its data can't be downloaded through it.
            if (isset($block->config->preferences) && is_array($block->config->preferences)) {
                $block->config->preferences['exportdata'] = 0;
            }
            $block->config->{self::ITEM_KEY} = $item->get_shortname();
            $block->config->{self::HASH_KEY} = $hash;
            $block->instance_config_commit();
        }

        return $block;
    }

    /**
     * Follow a renamed item.
     *
     * @param string $oldshortname
     * @param string $newshortname
     */
    public static function rename(string $oldshortname, string $newshortname): void {
        global $DB;
        $instance = self::find($oldshortname);
        if ($instance) {
            $DB->set_field('block_instances', 'subpagepattern', self::key($newshortname), ['id' => $instance->id]);
            $block = block_instance('dash', $DB->get_record('block_instances', ['id' => $instance->id]));
            $block->config->{self::ITEM_KEY} = $newshortname;
            $block->instance_config_commit();
        }
    }

    /**
     * Delete the host block of an item, with its files.
     *
     * @param string $shortname
     */
    public static function delete(string $shortname): void {
        $instance = self::find($shortname);
        if ($instance) {
            blocks_delete_instance($instance);
        }
    }

    /**
     * The host block row of an item.
     *
     * @param string $shortname
     * @return \stdClass|null
     */
    protected static function find(string $shortname): ?\stdClass {
        global $DB;

        $instances = $DB->get_records('block_instances', [
            'blockname' => 'dash',
            'pagetypepattern' => self::PAGETYPE,
            'subpagepattern' => self::key($shortname),
        ], 'id');
        foreach ($instances as $instance) {
            $config = unserialize_object(base64_decode((string) $instance->configdata));
            if (is_object($config) && ($config->{self::ITEM_KEY} ?? null) === $shortname) {
                return $instance;
            }
        }
        return null;
    }

    /**
     * The key of an item's host block, in the indexed subpage column, which holds 16 characters.
     *
     * @param string $shortname
     * @return string
     */
    private static function key(string $shortname): string {
        return substr(sha1($shortname), 0, 16);
    }

    /**
     * Whether a block row is the host block of a gallery item.
     *
     * @param \stdClass $instance A row of block_instances.
     * @return bool
     */
    public static function is_host(\stdClass $instance): bool {
        return ($instance->pagetypepattern ?? '') === self::PAGETYPE;
    }

    /**
     * Refuse a host block where a block is loaded by its id: it is no block anyone sees, its data is the item's.
     *
     * @param \stdClass $instance A row of block_instances.
     * @throws \moodle_exception
     */
    public static function refuse(\stdClass $instance): void {
        if (self::is_host($instance)) {
            throw new \moodle_exception('nopermissions', 'error', '', get_string('view'));
        }
    }
}
