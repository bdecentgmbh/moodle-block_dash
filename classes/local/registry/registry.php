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
 * The field attributes, filters and conditions of Dash data sources, by name.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\registry;

use block_dash\hook\register_data_components;
use block_dash\local\data_grid\field\attribute\abstract_field_attribute;
use block_dash\local\data_grid\filter\condition;
use block_dash\local\data_grid\filter\filter_interface;
use coding_exception;
use lang_string;
use moodle_url;

/**
 * The field attributes, filters, conditions, shared tables and row filters of Dash data sources, by name.
 *
 * Data source definitions name the attributes, filters and conditions they use. Only what is registered here can be
 * named, and only with the options it declares, so a definition can't reach arbitrary PHP. block_dash registers its
 * own in builtin_components; other plugins use the hook register_data_components.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registry {
    /** @var string A field attribute. */
    public const ATTRIBUTE = 'attribute';

    /** @var string A filter that users set. */
    public const FILTER = 'filter';

    /** @var string A condition that the block sets. */
    public const CONDITION = 'condition';

    /** Tables whose fields PHP defines, such as the user table with its privacy rules, shared by data sources. */
    public const TABLE = 'table';

    /** @var string A filter that drops rows after the query, by rules of Moodle that SQL can't express. */
    public const ROW_FILTER = 'row_filter';

    /** @var string[] The kinds of entries. */
    public const KINDS = [self::ATTRIBUTE, self::FILTER, self::CONDITION, self::TABLE, self::ROW_FILTER];

    /**
     * Types of options, and what a definition gives for them:
     * text: a string; langstring: "string:component/identifier" or text; int; bool; url: a URL on this site, with
     * parameters named after fields of the row; field: the name of another field of the row; pix: an icon name;
     * list: a list of strings.
     *
     * @var string[]
     */
    public const OPTION_TYPES = ['text', 'langstring', 'int', 'bool', 'url', 'field', 'pix', 'list'];

    /** @var registry|null The registry of this request. */
    private static ?registry $instance = null;

    /** @var entry[][] Entries by kind and name. */
    private array $entries = [
        self::ATTRIBUTE => [], self::FILTER => [], self::CONDITION => [], self::TABLE => [], self::ROW_FILTER => [],
    ];

    /**
     * The registry, built on first use in a request.
     *
     * @return registry
     */
    public static function instance(): registry {
        if (self::$instance === null) {
            $registry = new registry();
            builtin_components::register(new register_data_components($registry));
            \core\di::get(\core\hook\manager::class)->dispatch(new register_data_components($registry));
            self::$instance = $registry;
        }
        return self::$instance;
    }

    /**
     * Forget the registry, so it is built again. For tests and after plugins changed.
     */
    public static function reset(): void {
        self::$instance = null;
    }

    /**
     * Add an entry. A name that is taken keeps its first entry.
     *
     * @param entry $entry
     * @throws coding_exception When the entry is malformed.
     */
    public function add(entry $entry): void {
        if (!in_array($entry->kind, self::KINDS, true)) {
            throw new coding_exception("Unknown kind of Dash data component: {$entry->kind}");
        }
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $entry->name)) {
            throw new coding_exception("Invalid name of a Dash data component: {$entry->name}");
        }
        $base = [
            self::ATTRIBUTE => abstract_field_attribute::class,
            self::FILTER => filter_interface::class,
            self::CONDITION => condition::class,
            self::TABLE => \block_dash\local\dash_framework\structure\table::class,
            self::ROW_FILTER => \block_dash\local\row_filter\row_filter::class,
        ][$entry->kind];
        if (!is_a($entry->class, $base, true)) {
            throw new coding_exception("{$entry->class} is not a $base, so it can't be the {$entry->kind} {$entry->name}");
        }
        foreach ($entry->options as $option => $type) {
            if (!is_string($option) || !in_array($type, self::OPTION_TYPES, true)) {
                throw new coding_exception("Invalid option of the {$entry->kind} {$entry->name}: $option");
            }
        }
        if (isset($this->entries[$entry->kind][$entry->name])) {
            $taken = $this->entries[$entry->kind][$entry->name];
            if ($taken->class !== $entry->class) {
                debugging("The Dash {$entry->kind} {$entry->name} is already {$taken->class}, " .
                    "so {$entry->class} isn't registered under that name.", DEBUG_DEVELOPER);
            }
            return;
        }
        $this->entries[$entry->kind][$entry->name] = $entry;
    }

    /**
     * An entry, if it is registered.
     *
     * @param string $kind One of KINDS.
     * @param string $name
     * @return entry|null
     */
    public function get(string $kind, string $name): ?entry {
        return $this->entries[$kind][$name] ?? null;
    }

    /**
     * All entries of a kind, by name.
     *
     * @param string $kind One of KINDS.
     * @param bool $internal Whether to include the entries that only PHP may use.
     * @return entry[]
     */
    public function get_all(string $kind, bool $internal = false): array {
        $entries = $this->entries[$kind] ?? [];
        ksort($entries);
        return $internal ? $entries : array_filter($entries, fn(entry $entry) => !$entry->internal);
    }

    /**
     * The name of the entry of a class, if it is registered.
     *
     * @param string $kind One of KINDS.
     * @param string $class
     * @return string|null
     */
    public function get_name_of_class(string $kind, string $class): ?string {
        foreach ($this->entries[$kind] ?? [] as $name => $entry) {
            if (ltrim($entry->class, '\\') === ltrim($class, '\\')) {
                return $name;
            }
        }
        return null;
    }

    /**
     * Create a table a definition names, whose fields PHP defines.
     *
     * @param string $name
     * @return \block_dash\local\dash_framework\structure\table
     * @throws coding_exception When it isn't registered for definitions.
     */
    public function create_table(string $name): \block_dash\local\dash_framework\structure\table {
        $class = $this->get_for_definitions(self::TABLE, $name)->class;
        return new $class();
    }

    /**
     * Create a row filter from its name and the options a definition gives.
     *
     * @param string $name
     * @param array $options
     * @return \block_dash\local\row_filter\row_filter
     * @throws coding_exception When it isn't registered for definitions, or an option isn't declared, valid or given.
     */
    public function create_row_filter(string $name, array $options = []): \block_dash\local\row_filter\row_filter {
        $entry = $this->get_for_definitions(self::ROW_FILTER, $name);
        $class = $entry->class;
        return new $class($this->convert_options($entry, $options));
    }

    /**
     * Create a field attribute from its name and the options a definition gives.
     *
     * @param string $name
     * @param array $options
     * @return abstract_field_attribute
     * @throws coding_exception When it isn't registered for definitions, or an option isn't declared or valid.
     */
    public function create_attribute(string $name, array $options = []): abstract_field_attribute {
        $entry = $this->get_for_definitions(self::ATTRIBUTE, $name);
        $class = $entry->class;
        return new $class($this->convert_options($entry, $options));
    }

    /**
     * Create a filter or condition from its name, the name it gets in the data source, its SQL and its options.
     *
     * Every filter and condition accepts the option label; filters also operation, one of the operations they support.
     *
     * @param string $kind FILTER or CONDITION.
     * @param string $name Name of the registered filter or condition.
     * @param string $filtername Name in the data source, under which blocks save its settings.
     * @param string $select SQL of the column it works on.
     * @param array $options
     * @return filter_interface
     * @throws coding_exception When it isn't registered for definitions, or an option isn't declared or valid.
     */
    public function create_filter(
        string $kind,
        string $name,
        string $filtername,
        string $select,
        array $options = []
    ): filter_interface {
        if (!in_array($kind, [self::FILTER, self::CONDITION], true)) {
            throw new coding_exception("Not a filter or condition: $kind");
        }
        $entry = $this->get_for_definitions($kind, $name);
        $operation = $options['operation'] ?? null;
        unset($options['operation']);
        if ($operation !== null && $kind === self::CONDITION) {
            throw new coding_exception("The condition $name takes no operation");
        }
        $label = $options['label'] ?? '';
        unset($options['label']);

        $options = $this->convert_options($entry, $options);
        $label = $label === '' ? '' : $this->convert_value('langstring', $label);
        if ($entry->factory) {
            $filter = ($entry->factory)($filtername, $select, $options);
        } else {
            $class = $entry->class;
            $filter = new $class($filtername, $select);
        }
        if ($label !== '') {
            $filter->set_label($label);
        }
        if ($operation !== null) {
            $filter->set_operation((string) $operation);
        }
        return $filter;
    }

    /**
     * An entry that definitions may use.
     *
     * @param string $kind
     * @param string $name
     * @return entry
     * @throws coding_exception
     */
    private function get_for_definitions(string $kind, string $name): entry {
        $entry = $this->get($kind, $name);
        if (!$entry || $entry->internal) {
            throw new coding_exception("No Dash $kind is registered as $name for data source definitions");
        }
        return $entry;
    }

    /**
     * Check the options a definition gives against those the entry declares, and turn them into PHP values.
     *
     * @param entry $entry
     * @param array $options
     * @return array
     * @throws coding_exception
     */
    private function convert_options(entry $entry, array $options): array {
        $converted = [];
        foreach ($options as $option => $value) {
            if (!isset($entry->options[$option])) {
                throw new coding_exception("The {$entry->kind} {$entry->name} has no option $option");
            }
            $converted[$option] = $this->convert_value($entry->options[$option], $value);
        }
        return $converted;
    }

    /**
     * Turn the value of an option into the PHP value its type stands for.
     *
     * @param string $type One of OPTION_TYPES.
     * @param mixed $value
     * @return mixed
     * @throws coding_exception When the value doesn't fit the type.
     */
    private function convert_value(string $type, $value) {
        switch ($type) {
            case 'int':
                if (!is_numeric($value) || (int) $value != $value) {
                    throw new coding_exception('Not a whole number: ' . json_encode($value));
                }
                return (int) $value;
            case 'bool':
                return (bool) $value;
            case 'list':
                if (!is_array($value)) {
                    throw new coding_exception('Not a list: ' . json_encode($value));
                }
                return array_map('strval', array_values($value));
            case 'url':
                // Only URLs on this site: a definition must not send users elsewhere.
                $value = (string) $value;
                if (!preg_match('~^/(?!/)~', $value)) {
                    throw new coding_exception("Not a URL on this site: $value");
                }
                return new moodle_url($value);
            case 'field':
            case 'pix':
                if (!is_string($value) || !preg_match('~^[a-z0-9_/:-]+$~i', $value)) {
                    throw new coding_exception('Not a name: ' . json_encode($value));
                }
                return $value;
            case 'langstring':
                if (is_string($value) && preg_match('~^string:([a-z0-9_]+)/([a-zA-Z0-9_:.-]+)$~', $value, $matches)) {
                    if (!get_string_manager()->string_exists($matches[2], $matches[1])) {
                        throw new coding_exception("No such string: $value");
                    }
                    return new lang_string($matches[2], $matches[1]);
                }
                return (string) $value;
            default:
                if (!is_scalar($value)) {
                    throw new coding_exception('Not text: ' . json_encode($value));
                }
                return (string) $value;
        }
    }
}
