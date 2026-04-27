<?php
// core/DB.php — Query Builder Ringan (PHP Native + PDO)

class DB {
    private static ?PDO $pdo = null;

    public static function connect(): PDO {
        if (self::$pdo === null) {
            $cfg = require __DIR__ . '/../config/database.php';
            $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']};charset={$cfg['charset']}";
            self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $cfg['options']);
        }
        return self::$pdo;
    }

    public static function table(string $table): QueryBuilder { return new QueryBuilder(self::connect(), $table); }
    public static function query(string $sql, array $bindings = []): array|false {
        $stmt = self::connect()->prepare($sql); $stmt->execute($bindings);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function raw(string $sql, array $bindings = []): array|bool { return self::query($sql, $bindings); }
    public static function exec(string $sql, array $bindings = []): int {
        $stmt = self::connect()->prepare($sql); $stmt->execute($bindings); return $stmt->rowCount();
    }
    public static function lastId(): string { return self::connect()->lastInsertId(); }
    public static function beginTransaction(): void { self::connect()->beginTransaction(); }
    public static function commit(): void           { self::connect()->commit(); }
    public static function rollback(): void         { self::connect()->rollBack(); }
}

class QueryBuilder {
    private PDO $pdo; private string $table;
    private array $wheres=[]; private array $bindings=[]; private array $orders=[];
    private ?int $limitVal=null; private ?int $offsetVal=null;
    private string $selectCols='*'; private array $joins=[];

    private function wrapCol(string $col): string {
        $col = trim($col);
        if ($col==='*' || str_contains($col,'(') || str_contains($col,' ')) return $col;
        if (str_contains($col,'.')) { [$t,$c]=explode('.',$col,2); return "`$t`.`".trim($c)."`"; }
        return "`$col`";
    }
    private function parseTableExpr(string $expr): string {
        $expr=trim($expr);
        if (preg_match('/^(\w+)\s+(?:as\s+)?(\w+)$/i',$expr,$m)) return "`{$m[1]}` AS `{$m[2]}`";
        return "`$expr`";
    }
    public function __construct(PDO $pdo, string $table) { $this->pdo=$pdo; $this->table=$table; }
    public function select(string $cols): static { $this->selectCols=$cols; return $this; }
    public function limit(int $n): static  { $this->limitVal=$n;  return $this; }
    public function offset(int $n): static { $this->offsetVal=$n; return $this; }
    public function where(string $col, mixed $val, string $op='='): static {
        $this->wheres[]=$this->wrapCol($col)." $op ?"; $this->bindings[]=$val; return $this;
    }
    public function whereNull(string $col): static    { $this->wheres[]=$this->wrapCol($col)." IS NULL"; return $this; }
    public function whereNotNull(string $col): static { $this->wheres[]=$this->wrapCol($col)." IS NOT NULL"; return $this; }
    public function whereIn(string $col, array $vals): static {
        if (empty($vals)) { $this->wheres[]='1=0'; return $this; }
        $ph=implode(',',array_fill(0,count($vals),'?'));
        $this->wheres[]=$this->wrapCol($col)." IN ($ph)";
        foreach ($vals as $v) $this->bindings[]=$v; return $this;
    }
    public function whereDate(string $col, string $date): static {
        $this->wheres[]="DATE(".$this->wrapCol($col).") = ?"; $this->bindings[]=$date; return $this;
    }
    public function whereBetween(string $col, mixed $from, mixed $to): static {
        $this->wheres[]=$this->wrapCol($col)." BETWEEN ? AND ?";
        $this->bindings[]=$from; $this->bindings[]=$to; return $this;
    }
    public function whereRaw(string $raw, array $bindings=[]): static {
        $this->wheres[]=$raw; foreach($bindings as $b) $this->bindings[]=$b; return $this;
    }
    public function join(string $table, string $on, string $type='INNER'): static {
        $this->joins[]="$type JOIN ".$this->parseTableExpr($table)." ON $on"; return $this;
    }
    public function leftJoin(string $table, string $on): static { return $this->join($table,$on,'LEFT'); }
    public function orderBy(string $col, string $dir='ASC'): static {
        $this->orders[]=$this->wrapCol($col)." ".(strtoupper($dir)==='DESC'?'DESC':'ASC'); return $this;
    }
    public function orderByRaw(string $raw): static { $this->orders[]=$raw; return $this; }
    private function buildSelect(): string {
        $sql="SELECT {$this->selectCols} FROM `{$this->table}`";
        if ($this->joins)  $sql.=' '.implode(' ',$this->joins);
        if ($this->wheres) $sql.=' WHERE '.implode(' AND ',$this->wheres);
        if ($this->orders) $sql.=' ORDER BY '.implode(', ',$this->orders);
        if ($this->limitVal!==null)  $sql.=" LIMIT {$this->limitVal}";
        if ($this->offsetVal!==null) $sql.=" OFFSET {$this->offsetVal}";
        return $sql;
    }
    public function get(): array {
        $stmt=$this->pdo->prepare($this->buildSelect()); $stmt->execute($this->bindings); return $stmt->fetchAll();
    }
    public function first(): ?array { $this->limitVal=1; return $this->get()[0]??null; }
    public function count(): int {
        [$sl,$so,$sc,$ord]=[$this->limitVal,$this->offsetVal,$this->selectCols,$this->orders];
        $this->selectCols='COUNT(*) as total'; $this->limitVal=$this->offsetVal=null; $this->orders=[];
        $stmt=$this->pdo->prepare($this->buildSelect()); $stmt->execute($this->bindings); $row=$stmt->fetch();
        [$this->limitVal,$this->offsetVal,$this->selectCols,$this->orders]=[$sl,$so,$sc,$ord];
        return (int)($row['total']??0);
    }
    public function sum(string $col): float {
        $saved=$this->selectCols; $this->selectCols="SUM(`$col`) as total";
        $stmt=$this->pdo->prepare($this->buildSelect()); $stmt->execute($this->bindings); $row=$stmt->fetch();
        $this->selectCols=$saved; return (float)($row['total']??0);
    }
    public function pluck(string $col): array { return array_column($this->get(),$col); }
    public function insert(array $data): int|string {
        $cols=implode('`,`',array_keys($data)); $plh=implode(',',array_fill(0,count($data),'?'));
        $stmt=$this->pdo->prepare("INSERT INTO `{$this->table}` (`$cols`) VALUES ($plh)");
        $stmt->execute(array_values($data)); return $this->pdo->lastInsertId();
    }
    public function insertMany(array $rows): int {
        if (empty($rows)) return 0;
        $cols=implode('`,`',array_keys($rows[0]));
        $plh='('.implode(',',array_fill(0,count($rows[0]),'?')).')';
        $allPlh=implode(',',array_fill(0,count($rows),$plh));
        $vals=array_merge(...array_map('array_values',$rows));
        $stmt=$this->pdo->prepare("INSERT INTO `{$this->table}` (`$cols`) VALUES $allPlh");
        $stmt->execute($vals); return $stmt->rowCount();
    }
    public function update(array $data): int {
        $sets=implode(', ',array_map(fn($k)=>"`$k` = ?",array_keys($data)));
        $sql="UPDATE `{$this->table}` SET $sets";
        if ($this->wheres) $sql.=' WHERE '.implode(' AND ',$this->wheres);
        $stmt=$this->pdo->prepare($sql);
        $stmt->execute([...array_values($data),...$this->bindings]); return $stmt->rowCount();
    }
    public function delete(): int {
        $sql="DELETE FROM `{$this->table}`";
        if ($this->wheres) $sql.=' WHERE '.implode(' AND ',$this->wheres);
        $stmt=$this->pdo->prepare($sql); $stmt->execute($this->bindings); return $stmt->rowCount();
    }
    public function upsert(array $data, array $updateCols): int|string {
        $cols=implode('`,`',array_keys($data)); $plh=implode(',',array_fill(0,count($data),'?'));
        $update=implode(', ',array_map(fn($k)=>"`$k` = VALUES(`$k`)",$updateCols));
        $stmt=$this->pdo->prepare("INSERT INTO `{$this->table}` (`$cols`) VALUES ($plh) ON DUPLICATE KEY UPDATE $update");
        $stmt->execute(array_values($data)); return $this->pdo->lastInsertId()?:$stmt->rowCount();
    }
    public function paginate(int $perPage=15, int $page=1): array {
        $total=$this->count();
        $results=$this->limit($perPage)->offset(($page-1)*$perPage)->get();
        return ['data'=>$results,'total'=>$total,'per_page'=>$perPage,'current_page'=>$page,
                'last_page'=>max(1,(int)ceil($total/$perPage)),
                'from'=>$total?(($page-1)*$perPage)+1:0,'to'=>min($page*$perPage,$total)];
    }
}
