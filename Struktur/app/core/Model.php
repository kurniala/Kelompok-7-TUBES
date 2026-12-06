<?php
declare(strict_types=1);

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $type = is_int($val) ? PDO::PARAM_INT : (is_null($val) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(is_int($key) ? $key + 1 : $key, $val, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    protected function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected function value(string $sql, array $params = [])
    {
        $v = $this->run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    protected function table(string $table): QueryBuilder
    {
        return new QueryBuilder($table, fn (string $sql, array $p) => $this->run($sql, $p), fn () => $this->lastId());
    }

    public function lastId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function transaction(callable $fn)
    {
        $this->db->beginTransaction();
        try {
            $result = $fn();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

final class QueryBuilder
{
    private const OPS = ['=', '<>', '!=', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];

    private array $columns = [];
    private array $joins = [];
    private array $wheres = [];
    private array $groups = [];
    private array $orders = [];
    private array $params = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private int $n = 0;

    public function __construct(private string $table, private Closure $runner, private Closure $lastId)
    {
    }

    public function select(string ...$cols): self
    {
        array_push($this->columns, ...$cols);
        return $this;
    }

    public function selectRaw(string ...$exprs): self
    {
        return $this->select(...$exprs);
    }

    public function join(string $table, string $a, string $op, string $b, string $type = 'INNER'): self
    {
        $this->joins[] = "$type JOIN $table ON $a $op $b";
        return $this;
    }

    public function leftJoin(string $table, string $a, string $op, string $b): self
    {
        return $this->join($table, $a, $op, $b, 'LEFT');
    }

    public function where(string $col, mixed $op, mixed $val = null): self
    {
        if (func_num_args() === 2) {
            [$val, $op] = [$op, '='];
        }
        $op = strtoupper((string) $op);
        if (!in_array($op, self::OPS, true)) {
            throw new InvalidArgumentException("Operator tidak didukung: $op");
        }
        if ($val === null) {
            $this->wheres[] = $col . (in_array($op, ['<>', '!='], true) ? ' IS NOT NULL' : ' IS NULL');
            return $this;
        }
        $this->wheres[] = "$col $op " . $this->bind($val);
        return $this;
    }

    public function whereRaw(string $sql, array $bindings = []): self
    {
        $this->wheres[] = "($sql)";
        $this->params = array_merge($this->params, $bindings);
        return $this;
    }

    public function whereIn(string $col, array $values): self
    {
        if (!$values) {
            $this->wheres[] = '1=0';
            return $this;
        }
        $ph = array_map(fn ($v) => $this->bind($v), array_values($values));
        $this->wheres[] = "$col IN (" . implode(', ', $ph) . ')';
        return $this;
    }

    public function whereLike(array $cols, string $value): self
    {
        $parts = [];
        foreach ($cols as $c) {
            $parts[] = "$c LIKE " . $this->bind('%' . $value . '%');
        }
        $this->wheres[] = '(' . implode(' OR ', $parts) . ')';
        return $this;
    }

    public function when(mixed $cond, callable $fn): self
    {
        if ($cond) {
            $fn($this);
        }
        return $this;
    }

    public function groupBy(string ...$cols): self
    {
        array_push($this->groups, ...$cols);
        return $this;
    }

    public function orderBy(string $col, string $dir = 'ASC'): self
    {
        $this->orders[] = $col . (strtoupper($dir) === 'DESC' ? ' DESC' : ' ASC');
        return $this;
    }

    public function orderByRaw(string $sql): self
    {
        $this->orders[] = $sql;
        return $this;
    }

    public function limit(int $n): self
    {
        $this->limit = max(0, $n);
        return $this;
    }

    public function offset(int $n): self
    {
        $this->offset = max(0, $n);
        return $this;
    }

    public function toSql(): string
    {
        $sql = 'SELECT ' . ($this->columns ? implode(', ', $this->columns) : '*') . $this->fromSql();
        if ($this->groups) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        }
        if ($this->orders) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
            if ($this->offset !== null) {
                $sql .= ' OFFSET ' . $this->offset;
            }
        }
        return $sql;
    }

    public function get(): array
    {
        return ($this->runner)($this->toSql(), $this->params)->fetchAll();
    }

    public function first(): ?array
    {
        $row = ($this->runner)((clone $this)->limit(1)->toSql(), $this->params)->fetch();
        return $row === false ? null : $row;
    }

    public function value(?string $expr = null): mixed
    {
        $q = $expr === null ? clone $this : (clone $this)->resetColumns($expr);
        $v = ($this->runner)($q->limit(1)->toSql(), $this->params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public function count(): int
    {
        if ($this->groups) {
            $sql = 'SELECT COUNT(*) FROM (' . $this->toSql() . ') AS _c';
        } else {
            $sql = 'SELECT COUNT(*)' . $this->fromSql();
        }
        return (int) ($this->runner)($sql, $this->params)->fetchColumn();
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function paginate(int $page, int $perPage): array
    {
        $page = max(1, $page);
        $total = $this->count();
        $rows = (clone $this)->limit($perPage)->offset(($page - 1) * $perPage)->get();
        return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int) ceil($total / max(1, $perPage)))];
    }

    public function insert(array $data): int
    {
        $cols = array_keys($data);
        $ph = array_map(fn ($v) => $this->bind($v), array_values($data));
        ($this->runner)('INSERT INTO ' . $this->table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $ph) . ')', $this->params);
        return ($this->lastId)();
    }

    public function update(array $data): int
    {
        $this->requireWhere('UPDATE');
        $set = [];
        foreach ($data as $col => $v) {
            $set[] = "$col = " . $this->bind($v);
        }
        $sql = 'UPDATE ' . $this->table . ' SET ' . implode(', ', $set) . ' WHERE ' . implode(' AND ', $this->wheres);
        return ($this->runner)($sql, $this->params)->rowCount();
    }

    public function delete(): int
    {
        $this->requireWhere('DELETE');
        $sql = 'DELETE FROM ' . $this->table . ' WHERE ' . implode(' AND ', $this->wheres);
        return ($this->runner)($sql, $this->params)->rowCount();
    }

    private function fromSql(): string
    {
        $sql = ' FROM ' . $this->table;
        if ($this->joins) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        if ($this->wheres) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }
        return $sql;
    }

    private function bind(mixed $val): string
    {
        $key = ':qb' . $this->n++;
        $this->params[$key] = $val;
        return $key;
    }

    private function resetColumns(string $expr): self
    {
        $this->columns = [$expr];
        return $this;
    }

    private function requireWhere(string $verb): void
    {
        if (!$this->wheres) {
            throw new LogicException("$verb tanpa where() ditolak.");
        }
    }
}
