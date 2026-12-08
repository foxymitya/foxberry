<?php
/**
 * Foxberry — современный PHP 8.x Flat-File драйвер БД на JSON.
 *
 * Полностью заменяет устаревший txtSQL (который использовал eval() и cp1251),
 * сохраняя совместимость с 18-методным контрактом объекта $sql из Strawberry 1.1.3:
 *   connect, db_exists, createdb, selectdb, table_exists, createtable, droptable,
 *   altertable, describe, select, insert, update, delete, count, table_count,
 *   last_insert_id, strict, query_count.
 *
 * Гарантии:
 * - Нулевое использование eval()
 * - UTF-8 JSON с человекочитаемым форматированием
 * - Файловые блокировки flock() + атомарная запись (tmp -> rename)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

class FlatFileDB
{
    private string $baseDir;
    private string $currentDb = '';
    private bool $strictMode = false;
    private int $queries = 0;
    private array $lastInsertIds = [];
    /** @var array<string, array> */
    private array $memoryCache = [];

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, '/\\');
        if (!is_dir($this->baseDir)) {
            @mkdir($this->baseDir, 0755, true);
        }
    }

    public function connect(string $user = 'root', string $pass = ''): bool
    {
        return is_dir($this->baseDir);
    }

    public function strict(bool $enabled = true): void
    {
        $this->strictMode = $enabled;
    }

    public function query_count(): int
    {
        return $this->queries;
    }

    public function db_exists(string $db): bool
    {
        return is_dir($this->dbPath($db));
    }

    public function createdb(string $db): bool
    {
        $path = $this->dbPath($db);
        if (is_dir($path)) {
            return true;
        }
        return @mkdir($path, 0755, true);
    }

    public function selectdb(string $db): bool
    {
        if (!$this->db_exists($db)) {
            return false;
        }
        $this->currentDb = $db;
        return true;
    }

    public function table_exists(string $table, ?string $db = null): bool
    {
        return is_file($this->tablePath($table, $db));
    }

    /**
     * Поддерживает вызовы:
     *   $sql->createtable(['table' => 'news', 'columns' => [...]])
     *   $sql->createtable('news', [...])
     */
    public function createtable(array|string $arg, array $columns = []): bool
    {
        if (is_array($arg)) {
            $table = (string) ($arg['table'] ?? '');
            $columns = (array) ($arg['columns'] ?? []);
            $db = $arg['db'] ?? null;
        } else {
            $table = $arg;
            $db = null;
        }

        if ($table === '') {
            return false;
        }

        $data = [
            'schema'         => $columns,
            'auto_increment' => 0,
            'rows'           => [],
        ];

        $this->queries++;
        return $this->writeTable($table, $data, $db);
    }

    public function droptable(array|string $arg): bool
    {
        $table = is_array($arg) ? (string) ($arg['table'] ?? '') : $arg;
        $db = is_array($arg) ? ($arg['db'] ?? null) : null;
        $path = $this->tablePath($table, $db);
        unset($this->memoryCache[$path]);
        $this->queries++;
        return is_file($path) ? @unlink($path) : true;
    }

    public function describe(array|string $arg): array
    {
        $table = is_array($arg) ? (string) ($arg['table'] ?? '') : $arg;
        $db = is_array($arg) ? ($arg['db'] ?? null) : null;
        $data = $this->readTable($table, $db);
        return $data['schema'] ?? [];
    }

    public function altertable(array $arg): bool
    {
        $table = (string) ($arg['table'] ?? '');
        $action = strtolower((string) ($arg['action'] ?? ''));
        $name = (string) ($arg['name'] ?? '');
        $values = (array) ($arg['values'] ?? []);
        $db = $arg['db'] ?? null;

        return (bool) $this->withTableLock($table, $db, function () use ($table, $action, $name, $values, $db): bool {
            $data = $this->readTable($table, $db, true);
            if ($data === null) {
                return false;
            }

            if ($action === 'insert' && $name !== '') {
                $data['schema'][$name] = $values;
                $default = $this->defaultValueForColumn($values);
                foreach ($data['rows'] as &$row) {
                    if (!array_key_exists($name, $row)) {
                        $row[$name] = $default;
                    }
                }
                unset($row);
            } elseif ($action === 'drop' && $name !== '') {
                unset($data['schema'][$name]);
                foreach ($data['rows'] as &$row) {
                    unset($row[$name]);
                }
                unset($row);
            } elseif ($action === 'modify' && $name !== '') {
                $data['schema'][$name] = array_merge($data['schema'][$name] ?? [], $values);
            }

            $this->queries++;
            return $this->writeTable($table, $data, $db);
        });
    }

    public function select(array $arg): array
    {
        $table = (string) ($arg['table'] ?? '');
        $db = $arg['db'] ?? null;
        $data = $this->readTable($table, $db);
        $this->queries++;

        if ($data === null) {
            return [];
        }

        $rows = $data['rows'] ?? [];

        // Фильтрация WHERE
        if (!empty($arg['where'])) {
            $where = $arg['where'];
            $rows = array_values(array_filter(
                $rows,
                fn(array $row): bool => $this->matchesWhere($row, $where)
            ));
        }

        // Сортировка ORDER BY: ['date', 'DESC'] или [['sticky', 'DESC'], ['date', 'DESC']]
        if (!empty($arg['orderby'])) {
            $orderBy = $arg['orderby'];
            if (isset($orderBy[0]) && is_string($orderBy[0])) {
                $orderSpecs = [[$orderBy[0], strtoupper((string) ($orderBy[1] ?? 'ASC'))]];
            } else {
                $orderSpecs = $orderBy;
            }

            usort($rows, function (array $a, array $b) use ($orderSpecs): int {
                foreach ($orderSpecs as $spec) {
                    $col = (string) ($spec[0] ?? '');
                    $dir = strtoupper((string) ($spec[1] ?? 'ASC'));
                    $va = $a[$col] ?? null;
                    $vb = $b[$col] ?? null;

                    if (is_numeric($va) && is_numeric($vb)) {
                        $cmp = ($va <=> $vb);
                    } else {
                        $cmp = strnatcasecmp((string) $va, (string) $vb);
                    }

                    if ($cmp !== 0) {
                        return $dir === 'DESC' ? -$cmp : $cmp;
                    }
                }
                return 0;
            });
        }

        // Лимит: [offset, length] или [length]
        if (!empty($arg['limit'])) {
            $limit = (array) $arg['limit'];
            if (count($limit) === 1) {
                $rows = array_slice($rows, 0, max(0, (int) $limit[0]));
            } elseif (count($limit) >= 2) {
                $rows = array_slice($rows, max(0, (int) $limit[0]), max(0, (int) $limit[1]));
            }
        }

        // Проекция колонок SELECT
        if (!empty($arg['select']) && is_array($arg['select']) && !in_array('*', $arg['select'], true)) {
            $cols = $arg['select'];
            $rows = array_map(function (array $row) use ($cols): array {
                $out = [];
                foreach ($cols as $col) {
                    if (array_key_exists($col, $row)) {
                        $out[$col] = $row[$col];
                    }
                }
                return $out;
            }, $rows);
        }

        return $rows;
    }

    public function clearMemoryCache(): void
    {
        $this->memoryCache = [];
    }

    public function insert(array $arg): int|bool
    {
        $table = (string) ($arg['table'] ?? '');
        $values = (array) ($arg['values'] ?? []);
        $db = $arg['db'] ?? null;

        return $this->withTableLock($table, $db, function () use ($table, $values, $db): int|bool {
            $data = $this->readTable($table, $db, true);
            if ($data === null) {
                return false;
            }

            $schema = $data['schema'] ?? [];
            $row = [];
            $insertedId = null;

            foreach ($schema as $col => $meta) {
                if (!empty($meta['auto_increment'])) {
                    if (isset($values[$col]) && is_numeric($values[$col]) && (int) $values[$col] > 0) {
                        $id = (int) $values[$col];
                        if ($id > (int) $data['auto_increment']) {
                            $data['auto_increment'] = $id;
                        }
                    } else {
                        $data['auto_increment'] = (int) ($data['auto_increment'] ?? 0) + 1;
                        $id = $data['auto_increment'];
                    }
                    $row[$col] = $id;
                    $insertedId = $id;
                } elseif (array_key_exists($col, $values)) {
                    $row[$col] = $this->castValue($values[$col], $meta);
                } else {
                    $row[$col] = $this->defaultValueForColumn($meta);
                }
            }

            // Сохраняем дополнительные ключи, если не strictMode
            if (!$this->strictMode) {
                foreach ($values as $col => $val) {
                    if (!array_key_exists($col, $row)) {
                        $row[$col] = $val;
                    }
                }
            }

            $data['rows'][] = $row;
            $this->queries++;

            if (!$this->writeTable($table, $data, $db)) {
                return false;
            }

            if ($insertedId !== null) {
                $this->lastInsertIds[$table] = $insertedId;
                return $insertedId;
            }

            return true;
        });
    }

    public function update(array $arg): int
    {
        $table = (string) ($arg['table'] ?? '');
        $where = $arg['where'] ?? [];
        $values = (array) ($arg['values'] ?? []);
        $db = $arg['db'] ?? null;

        return (int) $this->withTableLock($table, $db, function () use ($table, $where, $values, $db): int {
            $data = $this->readTable($table, $db, true);
            if ($data === null) {
                return 0;
            }

            $schema = $data['schema'] ?? [];
            $updated = 0;

            foreach ($data['rows'] as &$row) {
                if (empty($where) || $this->matchesWhere($row, $where)) {
                    foreach ($values as $col => $val) {
                        if (isset($schema[$col])) {
                            $row[$col] = $this->castValue($val, $schema[$col]);
                        } elseif (!$this->strictMode) {
                            $row[$col] = $val;
                        }
                    }
                    $updated++;
                }
            }
            unset($row);

            $this->queries++;
            if ($updated > 0) {
                if (!$this->writeTable($table, $data, $db)) {
                    return 0;
                }
            }

            return $updated;
        });
    }

    public function delete(array $arg): int
    {
        $table = (string) ($arg['table'] ?? '');
        $where = $arg['where'] ?? [];
        $db = $arg['db'] ?? null;

        return (int) $this->withTableLock($table, $db, function () use ($table, $where, $db): int {
            $data = $this->readTable($table, $db, true);
            if ($data === null) {
                return 0;
            }

            $before = count($data['rows']);
            if (empty($where)) {
                $data['rows'] = [];
            } else {
                $data['rows'] = array_values(array_filter(
                    $data['rows'],
                    fn(array $row): bool => !$this->matchesWhere($row, $where)
                ));
            }

            $deleted = $before - count($data['rows']);
            $this->queries++;
            if ($deleted > 0) {
                if (!$this->writeTable($table, $data, $db)) {
                    return 0;
                }
            }

            return $deleted;
        });
    }

    public function count(array $arg): int
    {
        return count($this->select([
            'table' => $arg['table'] ?? '',
            'where' => $arg['where'] ?? [],
            'db'    => $arg['db'] ?? null,
        ]));
    }

    public function table_count(string $table, ?string $db = null): int
    {
        $data = $this->readTable($table, $db);
        return $data ? count($data['rows'] ?? []) : 0;
    }

    public function last_insert_id(?string $table = null): int
    {
        if ($table !== null && isset($this->lastInsertIds[$table])) {
            return (int) $this->lastInsertIds[$table];
        }
        if ($table !== null) {
            $data = $this->readTable($table);
            return (int) ($data['auto_increment'] ?? 0);
        }
        $last = end($this->lastInsertIds);
        return $last !== false ? (int) $last : 0;
    }

    /**
     * Инициализация всех таблиц схемы inc/db/database.inc.php, если их ещё нет.
     */
    public function ensureSchema(array $schemaDefinition): void
    {
        if ($this->currentDb === '') {
            $this->createdb('base');
            $this->selectdb('base');
        }
        foreach ($schemaDefinition as $table => $columns) {
            if (!$this->table_exists($table)) {
                $this->createtable($table, $columns);
                continue;
            }
            $existingSchema = $this->describe($table);
            foreach ($columns as $colName => $colSpec) {
                if (!array_key_exists($colName, $existingSchema)) {
                    $this->altertable([
                        'table'  => $table,
                        'action' => 'insert',
                        'name'   => $colName,
                        'values' => $colSpec,
                    ]);
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // Внутренние методы (WHERE-движок без eval, I/O с flock и rename)
    // ------------------------------------------------------------------

    private function dbPath(?string $db = null): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_\-]/', '', $db ?? $this->currentDb);
        return $this->baseDir . '/' . $name;
    }

    private function tablePath(string $table, ?string $db = null): string
    {
        $safeTable = preg_replace('/[^a-zA-Z0-9_\-]/', '', $table);
        return $this->dbPath($db) . '/' . $safeTable . '.json';
    }

    private function lockPath(string $table, ?string $db = null): string
    {
        return $this->tablePath($table, $db) . '.lock';
    }

    private function withTableLock(string $table, ?string $db, callable $fn): mixed
    {
        $dir = $this->dbPath($db);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $lockFile = $this->lockPath($table, $db);
        $fp = @fopen($lockFile, 'c+b');
        if ($fp === false) {
            throw new \RuntimeException('FlatFileDB: cannot open lock file for table ' . $table);
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            throw new \RuntimeException('FlatFileDB: cannot acquire LOCK_EX for table ' . $table);
        }
        try {
            unset($this->memoryCache[$this->tablePath($table, $db)]);
            return $fn();
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    private function readTable(string $table, ?string $db = null, bool $alreadyLocked = false): ?array
    {
        $path = $this->tablePath($table, $db);
        if (!$alreadyLocked && isset($this->memoryCache[$path])) {
            return $this->memoryCache[$path];
        }
        if (!is_file($path)) {
            return null;
        }

        $lockFp = null;
        if (!$alreadyLocked) {
            $lockFp = @fopen($this->lockPath($table, $db), 'c+b');
            if ($lockFp !== false) {
                flock($lockFp, LOCK_SH);
            }
        }

        try {
            $content = @file_get_contents($path);
            if ($content === false) {
                throw new \RuntimeException('FlatFileDB: failed to read table file ' . $path);
            }
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($decoded) || !isset($decoded['rows']) || !is_array($decoded['rows'])) {
                throw new \RuntimeException('FlatFileDB: corrupted table structure in ' . $path);
            }
        } catch (\JsonException $e) {
            throw new \RuntimeException('FlatFileDB: JSON decode error in ' . $path . ': ' . $e->getMessage(), 0, $e);
        } finally {
            if ($lockFp !== null && $lockFp !== false) {
                flock($lockFp, LOCK_UN);
                fclose($lockFp);
            }
        }

        $this->memoryCache[$path] = $decoded;
        return $decoded;
    }

    private function writeTable(string $table, array $data, ?string $db = null): bool
    {
        $dir = $this->dbPath($db);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $path = $this->tablePath($table, $db);
        $tmpPath = $path . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            return false;
        }

        $fp = @fopen($tmpPath, 'wb');
        if ($fp === false) {
            return false;
        }

        $written = fwrite($fp, $json);
        fflush($fp);
        fclose($fp);

        if ($written === false || $written !== strlen($json)) {
            @unlink($tmpPath);
            return false;
        }

        if (!@rename($tmpPath, $path)) {
            @unlink($tmpPath);
            return false;
        }

        $this->memoryCache[$path] = $data;
        return true;
    }

    private function defaultValueForColumn(array $meta): mixed
    {
        if (array_key_exists('default', $meta)) {
            return $meta['default'];
        }
        return match ($meta['type'] ?? 'string') {
            'int'   => 0,
            'bool'  => 0,
            'array' => [],
            default => '',
        };
    }

    private function castValue(mixed $val, array $meta): mixed
    {
        return match ($meta['type'] ?? 'string') {
            'int'   => (int) $val,
            'bool'  => $val ? 1 : 0,
            'array' => is_array($val) ? $val : ($val === '' || $val === null ? [] : [$val]),
            default => (string) $val,
        };
    }

    /**
     * Поддерживает 3 формата WHERE:
     * 1) Ассоциативный массив: ['id' => 5, 'hidden' => 0] (AND)
     * 2) Классический массив строк Strawberry/txtSQL: ['id = 5', 'and', 'hidden != 1']
     * 3) Callable: fn(array $row): bool
     */
    private function matchesWhere(array $row, array|callable $where): bool
    {
        if (is_callable($where)) {
            return (bool) $where($row);
        }

        // Ассоциативный массив
        if (!array_is_list($where)) {
            foreach ($where as $col => $expected) {
                $actual = $row[$col] ?? null;
                if (is_array($expected)) {
                    if (!in_array($actual, $expected, false)) {
                        return false;
                    }
                } elseif ($actual != $expected) {
                    return false;
                }
            }
            return true;
        }

        // Список строковых выражений с логическими операторами and / or
        $result = null;
        $logic = 'and';

        foreach ($where as $token) {
            if (!is_string($token)) {
                continue;
            }
            $trimmed = trim($token);
            $lower = strtolower($trimmed);
            if ($lower === 'and' || $lower === 'or') {
                $logic = $lower;
                continue;
            }

            $matched = $this->evalCondition($row, $trimmed);
            if ($result === null) {
                $result = $matched;
            } elseif ($logic === 'or') {
                $result = $result || $matched;
            } else {
                $result = $result && $matched;
            }
        }

        return $result ?? true;
    }

    private function evalCondition(array $row, string $expr): bool
    {
        // Операторы: !=, >=, <=, =~, !~, ?, !?, =, >, <
        if (!preg_match('/^([a-zA-Z0-9_]+)\s*(!=|>=|<=|=~|!~|!\?|\?|=|>|<)\s*(.*)$/s', $expr, $m)) {
            return false;
        }

        $col = $m[1];
        $op = $m[2];
        $rawVal = trim($m[3]);
        // Убираем обрамляющие кавычки, если есть
        if (
            (str_starts_with($rawVal, "'") && str_ends_with($rawVal, "'")) ||
            (str_starts_with($rawVal, '"') && str_ends_with($rawVal, '"'))
        ) {
            $rawVal = substr($rawVal, 1, -1);
        }

        $actual = $row[$col] ?? null;

        return match ($op) {
            '='  => is_array($actual) ? in_array($rawVal, $actual, false) : ((string) $actual === $rawVal || (is_numeric($actual) && is_numeric($rawVal) && $actual == $rawVal)),
            '!=' => is_array($actual) ? !in_array($rawVal, $actual, false) : ((string) $actual !== $rawVal && !(is_numeric($actual) && is_numeric($rawVal) && $actual == $rawVal)),
            '>'  => (float) $actual > (float) $rawVal,
            '<'  => (float) $actual < (float) $rawVal,
            '>=' => (float) $actual >= (float) $rawVal,
            '<=' => (float) $actual <= (float) $rawVal,
            '?'  => mb_stripos(is_array($actual) ? implode(',', $actual) : (string) $actual, $rawVal, 0, 'UTF-8') !== false,
            '!?' => mb_stripos(is_array($actual) ? implode(',', $actual) : (string) $actual, $rawVal, 0, 'UTF-8') === false,
            '=~' => (bool) @preg_match($this->normalizeRegex($rawVal), is_array($actual) ? implode(',', $actual) : (string) $actual),
            '!~' => !(bool) @preg_match($this->normalizeRegex($rawVal), is_array($actual) ? implode(',', $actual) : (string) $actual),
            default => false,
        };
    }

    private function normalizeRegex(string $pattern): string
    {
        if (str_starts_with($pattern, '/') && preg_match('/\/[a-zA-Z]*$/', $pattern)) {
            return $pattern . (str_contains(substr($pattern, strrpos($pattern, '/')), 'u') ? '' : 'u');
        }
        return '/' . str_replace('/', '\/', $pattern) . '/iu';
    }
}
