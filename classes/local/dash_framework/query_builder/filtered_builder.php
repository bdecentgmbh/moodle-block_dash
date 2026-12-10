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

namespace block_dash\local\dash_framework\query_builder;

use block_dash\local\row_filter\row_filter;

/**
 * A query whose rows go through a row filter before they are paged and counted.
 *
 * The database can't page or count rows that PHP drops afterwards, so this builder reads the rows of the query in
 * their order, in batches, from the first one, and runs each batch through the row filter. A page is the slice of
 * the kept rows from limitfrom; reading stops once the page is full. The count reads on to the end. Both share what
 * was read: the scans are kept by the data source for the request, keyed by the SQL with its values and the user, so
 * the count goes on from where the page stopped and a second page doesn't read the rows again.
 *
 * Reading is limited, so a filter that drops most rows of a large query can't read the whole table:
 * - at most $maxscan rows of the query are read; after that the count is the rows kept so far, and is_truncated()
 *   says that there may be more;
 * - reading stops once $maxkeep rows are kept, the most the block shows;
 * - every query of a batch has the time limit of the builder.
 *
 * Rows are keyed by their first column, as get_records_sql() keys them: a row whose key was read before is skipped.
 *
 * @package    block_dash
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class filtered_builder extends builder {
    /** @var int Rows of the query read at most by default. */
    public const MAX_SCAN = 5000;

    /** @var row_filter */
    protected $rowfilter;

    /** @var \ArrayObject Scans by key, shared by the builders of a data source. */
    protected $scans;

    /** @var int Rows of the query read at most, 0 for no limit. */
    protected $maxscan;

    /** @var int Rows kept at most, 0 for no limit. */
    protected $maxkeep;

    /** @var bool Whether the last scan stopped at $maxscan before the end of the query. */
    protected $truncated = false;

    /**
     * Constructor.
     *
     * @param row_filter $rowfilter
     * @param \ArrayObject|null $scans Scans to share with other builders of the same data source.
     * @param int $maxscan Rows of the query read at most, 0 for no limit.
     * @param int $maxkeep Rows kept at most, 0 for no limit: the most rows the block shows.
     */
    public function __construct(
        row_filter $rowfilter,
        ?\ArrayObject $scans = null,
        int $maxscan = self::MAX_SCAN,
        int $maxkeep = 0
    ) {
        $this->rowfilter = $rowfilter;
        $this->scans = $scans ?? new \ArrayObject();
        $this->maxscan = max(0, $maxscan);
        $this->maxkeep = max(0, $maxkeep);
    }

    /**
     * The row filter.
     *
     * @return row_filter
     */
    public function get_row_filter(): row_filter {
        return $this->rowfilter;
    }

    /**
     * The rows of the page that the row filter keeps.
     *
     * @return \stdClass[] Keyed by their first column.
     */
    public function query() {
        $limitnum = $this->get_limitnum();
        $scan = $this->scan($limitnum > 0 ? $this->get_limitfrom() + $limitnum : null);
        return array_slice($scan->rows, $this->get_limitfrom(), $limitnum > 0 ? $limitnum : null, true);
    }

    /**
     * The number of rows the row filter keeps, up to the limits of reading.
     *
     * @param bool $isunique Ignored: rows are counted by their first column.
     * @return int
     */
    public function count($isunique): int {
        return count($this->scan(null)->rows);
    }

    /**
     * Whether the count stopped at the most rows that may be read, so that there may be more rows than it says.
     *
     * @return bool
     */
    public function is_truncated(): bool {
        return $this->truncated;
    }

    /**
     * Read the query until the kept rows reach a number, or to its end.
     *
     * @param int|null $needed Kept rows needed, null for all.
     * @return \stdClass The scan: rows kept, offset of the next row to read, whether it is done and truncated.
     */
    protected function scan(?int $needed): \stdClass {
        global $DB;

        [$sql, $params] = $this->get_sql_and_params();
        $key = self::scan_key($sql, $params);
        if (!isset($this->scans[$key])) {
            $this->scans[$key] = (object) ['rows' => [], 'offset' => 0, 'done' => false, 'truncated' => false];
        }
        $scan = $this->scans[$key];

        while (!$scan->done && ($needed === null || count($scan->rows) < $needed)) {
            if ($this->maxkeep && count($scan->rows) >= $this->maxkeep) {
                $scan->done = true;
                break;
            }
            $batch = max($this->rowfilter->get_batch_size(), $needed === null ? 0 : $needed - count($scan->rows));
            // At the most rows that may be read, one more row says whether the query has more.
            $probe = 0;
            if ($this->maxscan && $scan->offset + $batch >= $this->maxscan) {
                $batch = $this->maxscan - $scan->offset;
                $probe = 1;
            }
            $records = statement_timeout::run($this->timeout, function () use ($DB, $sql, $params, $scan, $batch, $probe) {
                $recordset = $DB->get_recordset_sql($sql, $params, $scan->offset, $batch + $probe);
                $records = [];
                foreach ($recordset as $record) {
                    $records[] = $record;
                }
                $recordset->close();
                return $records;
            });
            if (count($records) < $batch + $probe) {
                $scan->done = true;
            } else if ($probe) {
                array_pop($records);
                $scan->done = $scan->truncated = true;
            }
            $scan->offset += count($records);
            $rows = [];
            foreach ($records as $record) {
                $key = (string) array_values((array) $record)[0];
                if (!isset($scan->rows[$key]) && !isset($rows[$key])) {
                    $rows[$key] = $record;
                }
            }
            foreach ($rows ? $this->rowfilter->filter($rows) : [] as $key => $row) {
                $scan->rows[$key] = $row;
            }
            if ($this->maxkeep && count($scan->rows) > $this->maxkeep) {
                $scan->rows = array_slice($scan->rows, 0, $this->maxkeep, true);
            }
        }
        $this->truncated = $scan->truncated;
        return $scan;
    }

    /**
     * The key of a scan: the SQL with the values of its parameters, whose names differ each time a query is built, and
     * the user, whom the row filter checks.
     *
     * @param string $sql
     * @param array $params
     * @return string
     */
    protected static function scan_key(string $sql, array $params): string {
        global $USER;
        $sql = preg_replace_callback(
            '/(?<!:):([a-z_][a-z0-9_]*)/i',
            fn($match) => array_key_exists($match[1], $params) ? json_encode($params[$match[1]]) : $match[0],
            $sql
        );
        return sha1($sql . '|' . json_encode(array_filter($params, 'is_int', ARRAY_FILTER_USE_KEY))) . '-' . ($USER->id ?? 0);
    }
}
