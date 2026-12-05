<?php
declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'KantinGo');
}
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/kantingo');
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', __DIR__);
}

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'kantingo_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}

if (!defined('MIDTRANS_IS_PRODUCTION')) {
    define('MIDTRANS_IS_PRODUCTION', false);
}
if (!defined('MIDTRANS_SERVER_KEY')) {
    define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-GANTI_DENGAN_SERVER_KEY_ANDA');
}
if (!defined('MIDTRANS_CLIENT_KEY')) {
    define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-GANTI_DENGAN_CLIENT_KEY_ANDA');
}

date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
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
            die("Koneksi database gagal: " . $e->getMessage());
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
            die("Insert failed: " . $e->getMessage());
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

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function redirect(string $path): never
{
    if (preg_match('/^https?:\/\//i', $path)) {
        header('Location: ' . $path);
    } elseif (str_starts_with($path, './') || str_starts_with($path, '../')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . $path);
    }
    exit;
}

function js_redirect(string $url): never
{
    echo '<script>window.location.assign(' . json_encode($url) . ');</script>';
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
            . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
}

function current_user(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function require_login(): void
{
    if (!current_user() || empty($_SESSION['login'])) {
        flash('Silakan login terlebih dahulu.', 'warning');
        redirect('/');
    }
}

function require_role(string $role): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('403 - Akses ditolak.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('Token keamanan tidak valid. Muat ulang halaman.');
        }
    }
}

function cart_count(): int
{
    return array_sum(array_map(fn($x) => (int) ($x['qty'] ?? 0), $_SESSION['cart'] ?? []));
}

function status_pesanan_badge(string $status): string
{
    return match ($status) {
        'menunggu_pembayaran' => '<span class="badge text-bg-secondary">Menunggu Pembayaran</span>',
        'menunggu' => '<span class="badge text-bg-info">Menunggu Konfirmasi</span>',
        'diproses' => '<span class="badge text-bg-warning">Diproses</span>',
        'siap_diambil' => '<span class="badge text-bg-primary">Siap Diambil</span>',
        'selesai' => '<span class="badge text-bg-success">Selesai</span>',
        'dibatalkan' => '<span class="badge text-bg-danger">Dibatalkan</span>',
        default => '<span class="badge text-bg-light">' . e($status) . '</span>',
    };
}

function status_pembayaran_badge(string $status): string
{
    return match ($status) {
        'paid' => '<span class="badge text-bg-success">Lunas</span>',
        'pending' => '<span class="badge text-bg-warning">Belum Lunas</span>',
        'failed' => '<span class="badge text-bg-danger">Gagal / Batal</span>',
        'refunded' => '<span class="badge text-bg-info">Refund</span>',
        default => '<span class="badge text-bg-secondary">' . e($status) . '</span>',
    };
}

function metode_pembayaran_badge(string $jenis, ?string $metode = null): string
{
    if ($jenis === 'tunai') {
        return '<span class="badge text-bg-dark"><i class="bi bi-cash-coin me-1"></i>Tunai</span>';
    }
    $label = $metode && $metode !== 'midtrans' ? 'Midtrans (' . strtoupper($metode) . ')' : 'Midtrans';
    return '<span class="badge text-bg-primary"><i class="bi bi-credit-card me-1"></i>' . e($label) . '</span>';
}
