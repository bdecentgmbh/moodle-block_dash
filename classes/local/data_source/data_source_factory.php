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
 * Responsible for creating data sources on request.
 *
 * @package    block_dash
 * @copyright  2019 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_dash\local\data_source;

use block_dash\local\data_custom\abstract_custom_type;

/**
 * Responsible for creating data sources on request.
 *
 * @package block_dash
 */
class data_source_factory implements data_source_factory_interface {
    /**
     * Cache registered data sources so they are only retrieved once.
     *
     * @var array
     */
    private static $datasourceregistry;

    /**
     * Identifiers that data sources were registered under before, with the identifier they have now.
     *
     * @var array|null
     */
    private static $aliases;

    /**
     * Register and return data registry.
     *
     * @return array
     */
    protected static function get_data_source_registry() {
        if (is_null(self::$datasourceregistry)) {
            self::$datasourceregistry = [];
            self::$aliases = [];
            if ($pluginsfunction = get_plugins_with_function('register_data_sources')) {
                foreach ($pluginsfunction as $plugintype => $plugins) {
                    foreach ($plugins as $pluginfunction) {
                        foreach ($pluginfunction() as $datasourceinfo) {
                            self::$datasourceregistry[$datasourceinfo['identifier']] = $datasourceinfo;
                            foreach ($datasourceinfo['aliases'] ?? [] as $alias) {
                                self::$aliases[$alias] = $datasourceinfo['identifier'];
                            }
                        }
                    }
                }
            }
            $crd = \core_component::get_component_classes_in_namespace(null, 'local\\block_dash');
            foreach ($crd as $fullclassname => $classpath) {
                if (is_subclass_of($fullclassname, abstract_data_source::class)) {
                    self::$datasourceregistry[$fullclassname] = [
                        'identifier' => $fullclassname,
                        'name' => abstract_data_source::get_name_from_class($fullclassname),
                        'help' => abstract_data_source::get_name_from_class($fullclassname, true),
                    ];
                }
            }

            if ($pluginsfunction = get_plugins_with_function('register_widget')) {
                foreach ($pluginsfunction as $plugintype => $plugins) {
                    foreach ($plugins as $pluginfunction) {
                        foreach ($pluginfunction() as $callback) {
                            self::$datasourceregistry[$callback['identifier']] = $callback + ['type' => 'widget'];
                        }
                    }
                }
            }

            // Attach the custom type of feature. For now its content.
            $crd = \core_component::get_component_classes_in_namespace(null, 'local\\block_dash');
            foreach ($crd as $fullclassname => $classpath) {
                if (is_subclass_of($fullclassname, abstract_custom_type::class)) {
                    self::$datasourceregistry[$fullclassname] = [
                        'identifier' => $fullclassname,
                        'name' => abstract_data_source::get_name_from_class($fullclassname),
                        'help' => abstract_data_source::get_name_from_class($fullclassname, true),
                        'type' => 'custom',
                    ];
                }
            }
        }

        return self::$datasourceregistry;
    }

    /**
     * Forget the registered data sources, so that they are registered again when they are needed next.
     *
     * For when the data sources that plugins register change, such as when a definition is saved.
     */
    public static function reset(): void {
        self::$datasourceregistry = null;
        self::$aliases = null;
    }

    /**
     * Check if data source identifier exists.
     *
     * @param string $identifier
     * @return bool
     */
    public static function exists($identifier) {
        return isset(self::get_data_source_registry()[self::resolve_identifier($identifier)]);
    }

    /**
     * The identifier a data source is registered under, also for the name of a class that has since been renamed.
     *
     * Block configurations name their data source, often by its class. Configurations from before a plugin renamed its
     * classes, as in backups, keep working through the plugin's db/renamedclasses.php, and configurations of a data
     * source that another replaced through the aliases the new one registers.
     *
     * @param string $identifier
     * @return string
     */
    protected static function resolve_identifier($identifier) {
        if (!is_string($identifier) || isset(self::get_data_source_registry()[$identifier])) {
            return $identifier;
        }
        // A data source that replaced the one of this identifier, such as a definition replacing a removed class.
        if (isset(self::$aliases[$identifier]) && isset(self::$datasourceregistry[self::$aliases[$identifier]])) {
            return self::$aliases[$identifier];
        }
        if (!class_exists($identifier)) {
            return $identifier;
        }
        $name = (new \ReflectionClass($identifier))->getName();
        return isset(self::get_data_source_registry()[$name]) ? $name : $identifier;
    }

    /**
     * The identifier a data source is registered under, for an identifier a block or file names.
     *
     * @param string $identifier
     * @return string
     */
    public static function get_identifier($identifier) {
        return self::resolve_identifier($identifier);
    }

    /**
     * Get data source info.
     *
     * @param string $identifier
     * @return array|null
     */
    public static function get_data_source_info($identifier) {
        if (self::exists($identifier)) {
            return self::get_data_source_registry()[self::resolve_identifier($identifier)];
        }

        return null;
    }

    /**
     * Whether the current user may set up and change blocks using a data source.
     *
     * @param string $identifier
     * @param \context $context
     * @return bool
     */
    public static function can_manage($identifier, \context $context) {
        $type = self::get_data_source_info($identifier)['type'] ?? 'datasource';

        switch ($type) {
            case 'widget':
                return has_capability('block/dash:managewidget', $context);
            case 'custom':
                return $identifier::has_capbility($context);
            default:
                return has_capability('block/dash:managedatasource', $context);
        }
    }

    /**
     * What another site needs to have the data source, for data sources a plugin creates on the site, such as
     * definitions. Their factory implements export_portable(string $identifier): ?array.
     *
     * @param string $identifier
     * @return array|null ['factory' => class, 'data' => array], or null when the data source is the same on every site.
     */
    public static function export_portable($identifier): ?array {
        $identifier = self::resolve_identifier($identifier);
        $factory = self::get_data_source_info($identifier)['factory'] ?? null;
        if (!$factory || $factory === self::class || !method_exists($factory, 'export_portable')) {
            return null;
        }
        $data = $factory::export_portable($identifier);
        return $data === null ? null : ['factory' => $factory, 'data' => $data];
    }

    /**
     * Create a data source from what export_portable() gave on another site, when it is missing here.
     *
     * The factory decides whether the current user may create it, through import_portable(array $data, bool $dryrun):
     * it returns the identifier, or throws when the user may not create it or it is invalid. With $dryrun it only checks.
     *
     * @param array $portable As export_portable() returns it.
     * @param bool $dryrun Only check that it could be created.
     * @return string The identifier of the data source.
     * @throws \moodle_exception When it can't or may not be created.
     */
    public static function import_portable(array $portable, bool $dryrun = false): string {
        $factory = $portable['factory'] ?? '';
        if (
            !is_string($factory) || !class_exists($factory) || !is_array($portable['data'] ?? null)
            || !is_subclass_of($factory, data_source_factory_interface::class) || !method_exists($factory, 'import_portable')
        ) {
            throw new \moodle_exception('importerrorportable', 'block_dash');
        }
        $identifier = $factory::import_portable($portable['data'], $dryrun);
        if (!$dryrun) {
            self::reset();
        }
        return $identifier;
    }

    /**
     * Build data source.
     *
     * @param string $identifier
     * @param \context $context
     * @return data_source_interface
     */
    public static function build_data_source($identifier, \context $context) {
        $identifier = self::resolve_identifier($identifier);
        if (!self::exists($identifier)) {
            return null;
        }

        $datasourceinfo = self::get_data_source_info($identifier);

        if (isset($datasourceinfo['factory']) && $datasourceinfo['factory'] != self::class) {
            return $datasourceinfo['factory']::build_data_source($identifier, $context);
        }

        if (!class_exists($identifier)) {
            return null;
        }

        return new $identifier($context);
    }

    /**
     * Get options array for select form fields.
     *
     * @param string $type
     * @return array
     */
    public static function get_data_source_form_options($type = '') {
        $options = [];
        $disabledaddons = block_dash_disabled_addons_list();

        foreach (self::get_data_source_registry() as $identifier => $datasourceinfo) {
            // Skip if the identifier or name matches any disabled addon.
            $dsname = isset($datasourceinfo['name']) ? strtolower($datasourceinfo['name']) : '';
            $skip = false;

            foreach ($disabledaddons as $addon) {
                if (strpos($identifier, $addon) !== false || $dsname === strtolower($addon)) {
                    $skip = true;
                    break;
                }
            }

            if ($skip) {
                continue;
            }

            if ($type) {
                if (isset($datasourceinfo['type']) && $datasourceinfo['type'] == $type) {
                    $options[$identifier] = [
                        'name' => $datasourceinfo['name'],
                        'help' => isset($datasourceinfo['help']) ? $datasourceinfo['help'] : '',
                    ];
                }
            } else {
                if (!isset($datasourceinfo['type'])) {
                    $options[$identifier] = [
                        'name' => $datasourceinfo['name'],
                        'help' => isset($datasourceinfo['help']) ? $datasourceinfo['help'] : '',
                    ];
                }
            }
        }

        return $options;
    }
}
