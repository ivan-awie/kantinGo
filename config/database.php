<?php
declare(strict_types=1);

// Konfigurasi dan koneksi DATABASE SAJA.
require_once __DIR__ . '/app.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', 'sql209.ezyro.com');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'ezyro_43600774_kantingo_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'ezyro_43600774');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('KANTINGO_DB_PASS') ?: 'ISI_PASSWORD_VPANEL_ANDA');
}

class Database
{
    private ?PDO $db = null;
    private string $servername = DB_HOST;
    private string $username = DB_USER;
    private string $password = DB_PASS;
    private string $dbname = DB_NAME;
    private string $port = DB_PORT;

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host={$this->servername};port={$this->port};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // Detail teknis hanya ditulis ke error log hosting, bukan ditampilkan ke pengunjung.
            error_log('[KantinGo][DATABASE] ' . $e->getMessage());
            throw new RuntimeException(
                'Koneksi database gagal. Periksa DB_HOST, DB_NAME, DB_USER, dan DB_PASS di config/database.php. Detail teknis tercatat di error log hosting.',
                0,
                $e
            );
        }
    }

    public function pdo(): PDO
    {
        return $this->db;
    }

    public function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function show(string $tabel): array
    {
        $query = $this->db->prepare("SELECT * FROM $tabel");
        $query->execute();
        return $query->fetchAll();
    }

    public function getWhere(string $tabel, array $where): array
    {
        $setCondition = [];
        $values = [];
        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $conditionString = implode(" AND ", $setCondition);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $conditionString");
        $query->execute($values);
        return $query->fetchAll();
    }

    public function get(string $tabel, array $where): array|false
    {
        $setCondition = [];
        $values = [];
        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $conditionString = implode(" AND ", $setCondition);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $conditionString LIMIT 1");
        $query->execute($values);
        return $query->fetch();
    }

    public function countWhere(string $tabel, array $where): int
    {
        $setCondition = [];
        $values = [];
        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $conditionString = implode(" AND ", $setCondition);
        $query = $this->db->prepare("SELECT COUNT(*) FROM $tabel WHERE $conditionString");
        $query->execute($values);
        return (int) $query->fetchColumn();
    }

    public function del(string $tabel, array $where): int
    {
        $setCondition = [];
        $values = [];
        foreach ($where as $key => $value) {
            $setCondition[] = "$key = ?";
            $values[] = $value;
        }

        $conditionString = implode(" AND ", $setCondition);
        $query = $this->db->prepare("DELETE FROM $tabel WHERE $conditionString");
        $query->execute($values);
        return $query->rowCount();
    }

    public function insert(string $table, array $data = []): int
    {
        try {
            $columnsArray = array_keys($data);
            $columnsString = implode(',', $columnsArray);
            $valuesArray = array_values($data);
            $valuesPlaceholder = rtrim(str_repeat('?,', count($valuesArray)), ',');

            $query = "INSERT INTO $table ($columnsString) VALUES ($valuesPlaceholder)";
            $statement = $this->db->prepare($query);
            $statement->execute($valuesArray);
            return 1;
        } catch (PDOException $e) {
            error_log('[KantinGo][DATABASE][INSERT] ' . $e->getMessage());
            throw new RuntimeException(
                'Penyimpanan data gagal. Periksa struktur tabel/kolom dan error log hosting.',
                0,
                $e
            );
        }
    }

    public function save(string $tabel, array $setvals = [], array $condition = []): int
    {
        try {
            $setExp = [];
            $values = [];
            foreach ($setvals as $key => $value) {
                $setExp[] = "$key = ?";
                $values[] = $value;
            }

            $setCondition = [];
            foreach ($condition as $key => $value) {
                $setCondition[] = "$key = ?";
                $values[] = $value;
            }

            $setString = implode(", ", $setExp);
            $conditionString = implode(" AND ", $setCondition);

            $stmt = $this->db->prepare("UPDATE $tabel SET $setString WHERE $conditionString");
            $stmt->execute($values);
            return 1;
        } catch (PDOException $e) {
            error_log('[KantinGo][DATABASE][UPDATE] ' . $e->getMessage());
            return 0;
        }
    }

    public function sql(string $sql, array $params = []): array
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function execSql(string $sql, array $params = []): int
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->rowCount();
    }
}

function db(): PDO
{
    static $instance = null;
    if ($instance === null) {
        $instance = new Database();
    }
    return $instance->pdo();
}
