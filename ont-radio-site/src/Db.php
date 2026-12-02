<?php
declare(strict_types=1);

/**
 * İnce PDO sarmalayıcı. Hem SQLite (yerel) hem MySQL (InfinityFree) ile çalışır.
 * Portable SQL alt kümesi kullanılır; tanımlayıcılar backtick ile çevrilir.
 */
final class Db
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function connect(): PDO
    {
        if (self::$pdo) return self::$pdo;

        $driver = (string) Config::get('db.driver', 'sqlite');
        self::$driver = $driver;

        if ($driver === 'mysql') {
            $host = (string) Config::get('db.host');
            $name = (string) Config::get('db.name');
            $user = (string) Config::get('db.user');
            $pass = (string) Config::get('db.pass');
            $charset = (string) Config::get('db.charset', 'utf8mb4');
            $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // MySQL 5.7+ / MariaDB uyumluluğu
            try { $pdo->exec("SET SESSION sql_mode = ''"); } catch (Throwable $e) { /* yoksay */ }
        } else {
            $path = (string) Config::get('db.sqlite_path');
            $dir = dirname($path);
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        }

        self::$pdo = $pdo;
        return $pdo;
    }

    public static function driver(): string { self::connect(); return self::$driver; }

    /** @return array<int,array<string,mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        $st = self::connect()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::connect()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = [], mixed $default = null): mixed
    {
        $st = self::connect()->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? $default : $v;
    }

    /** @return int etkilenen satır */
    public static function run(string $sql, array $params = []): int
    {
        $st = self::connect()->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO ' . self::q($table) . ' (' . implode(',', array_map([self::class, 'q'], $cols)) . ') VALUES (' . implode(',', array_map(fn($c) => ':' . $c, $cols)) . ')';
        $st = self::connect()->prepare($sql);
        foreach ($data as $k => $v) $st->bindValue(':' . $k, $v);
        $st->execute();
        return (int) self::connect()->lastInsertId();
    }

    /** REPLACE INTO — hem SQLite hem MySQL destekler. */
    public static function replace(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'REPLACE INTO ' . self::q($table) . ' (' . implode(',', array_map([self::class, 'q'], $cols)) . ') VALUES (' . implode(',', array_map(fn($c) => ':' . $c, $cols)) . ')';
        $st = self::connect()->prepare($sql);
        foreach ($data as $k => $v) $st->bindValue(':' . $k, $v);
        $st->execute();
        return (int) self::connect()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        // SET named + WHERE named karışımı (MySQL named/positional karışımına izin vermez)
        $set = implode(',', array_map(fn($c) => self::q($c) . ' = :set_' . $c, array_keys($data)));

        // WHERE içindeki '?' -> :w_0, :w_1...
        $wi = 0;
        $where = preg_replace_callback('/\?/', function () use (&$wi) { return ':w_' . ($wi++); }, $where);

        $sql = 'UPDATE ' . self::q($table) . ' SET ' . $set . ' WHERE ' . $where;
        $st = self::connect()->prepare($sql);
        foreach ($data as $k => $v) $st->bindValue(':set_' . $k, $v);
        foreach ($whereParams as $k => $v) {
            if (is_int($k)) $st->bindValue(':w_' . $k, $v);
            else $st->bindValue($k, $v);
        }
        $st->execute();
        return $st->rowCount();
    }

    public static function q(string $ident): string
    {
        return '`' . str_replace('`', '``', $ident) . '`';
    }

    public static function lastId(): int { return (int) self::connect()->lastInsertId(); }

    public static function exec(string $sql): void { self::connect()->exec($sql); }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::connect();
        $pdo->beginTransaction();
        try {
            $r = $fn($pdo);
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
