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

namespace block_dash\gallery;

use block_dash\local\data_source\data_source_factory;
use block_dash\local\porter;

/**
 * A data source, widget or custom feature offered by the feature chooser like a gallery item.
 *
 * It isn't stored: its setup is the feature alone, and the block gets the feature's defaults. It can't be embedded.
 *
 * @package    block_dash
 * @copyright  2026 bdecent GmbH <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feature_item extends item {
    /** Start of the shortnames of feature items, followed by the feature's identifier. */
    public const PREFIX = 'feature:';

    /** @var string Identifier of the data source, widget or custom feature. */
    protected $identifier;

    /** @var array Registry entry of the feature. */
    protected $info;

    /**
     * The item of a feature.
     *
     * @param string $identifier Identifier of a data source, widget or custom feature.
     * @return feature_item|null Null when there's no such feature.
     */
    public static function create(string $identifier): ?feature_item {
        $info = data_source_factory::get_data_source_info($identifier);
        if (!$info) {
            return null;
        }
        $identifier = data_source_factory::get_identifier($identifier);

        $item = new self();
        $item->identifier = $identifier;
        $item->info = $info;
        $item->shortname = self::PREFIX . $identifier;
        $item->source = self::get_component($identifier);
        $item->data = porter::decode(json_encode([
            'format' => porter::FORMAT,
            'version' => porter::VERSION,
            'requires' => array_values(array_unique(['block_dash', $item->source])),
            'name' => (string) $info['name'],
            'config' => [
                'title' => (string) $info['name'],
                'data_source_idnumber' => $identifier,
                'preferences' => [],
                'width' => 100,
            ],
        ]));
        return $item;
    }

    /**
     * The item of a shortname of a feature item.
     *
     * @param string $shortname
     * @return feature_item|null Null when it isn't a feature item's shortname, or there's no such feature.
     */
    public static function from_shortname(string $shortname): ?feature_item {
        if (strpos($shortname, self::PREFIX) !== 0) {
            return null;
        }
        return self::create(substr($shortname, strlen(self::PREFIX)));
    }

    /**
     * The component a feature comes from: the start of a class name, local_dash for definitions.
     *
     * @param string $identifier
     * @return string
     */
    public static function get_component(string $identifier): string {
        if (preg_match('/^\\\\?([a-z][a-z0-9]*_[a-z0-9_]+)\\\\/', $identifier, $matches)) {
            return $matches[1];
        }
        return 'local_dash';
    }

    /**
     * Identifier of the feature.
     *
     * @return string
     */
    public function get_identifier(): string {
        return $this->identifier;
    }

    /**
     * Data source, widget or custom feature.
     *
     * @return string 'datasource', 'widget' or 'custom'.
     */
    public function get_type(): string {
        return $this->info['type'] ?? 'datasource';
    }

    /**
     * Name of the feature.
     *
     * @return string
     */
    public function get_name(): string {
        return (string) $this->info['name'];
    }

    /**
     * The start of the feature's help, if it has one.
     *
     * @return string
     */
    public function get_description(): string {
        $help = $this->info['help'] ?? '';
        if (!is_array($help) || empty($help['name'])) {
            return '';
        }
        $identifier = $help['name'] . '_help';
        $component = $help['component'] ?? 'block_dash';
        if (!get_string_manager()->string_exists($identifier, $component)) {
            return '';
        }
        $text = trim(html_to_text(markdown_to_html(get_string($identifier, $component)), 0, false));
        return shorten_text(preg_split('/\R\s*\R/', $text)[0], 160);
    }

    /**
     * Not shipped as a file, nor saved on the site.
     *
     * @return bool
     */
    public function is_shipped(): bool {
        return false;
    }

    /**
     * Feature items can't be embedded.
     *
     * @return bool
     */
    public function is_embeddable(): bool {
        return false;
    }

    /**
     * Feature items have no preview image.
     *
     * @return \moodle_url|null
     */
    public function get_preview_url(): ?\moodle_url {
        return null;
    }
}
