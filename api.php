<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const CATEGORIES = ['Makan', 'Transportasi', 'Hiburan', 'Belanja', 'Tagihan', 'Pendidikan', 'Kesehatan', 'Lainnya'];

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'dompetin';
    $user = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASSWORD') ?: '';
    $server = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $safeName = preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    if ($safeName === '') {
        throw new RuntimeException('Nama database tidak valid.');
    }
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$safeName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$safeName};charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS transactions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            type ENUM("income", "expense") NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            category VARCHAR(40) NOT NULL,
            description VARCHAR(120) NOT NULL DEFAULT "",
            transaction_date DATE NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_transactions_date_type (transaction_date, type),
            INDEX idx_transactions_category_date (category, transaction_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS budgets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            month CHAR(7) NOT NULL,
            category VARCHAR(40) NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            UNIQUE KEY uq_budgets_month_category (month, category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    return $pdo;
}

function requestBody(): array
{
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        respond(['error' => 'Format data tidak valid.'], 400);
    }
    return $body;
}

function validMonth(mixed $month): string
{
    if (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        respond(['error' => 'Format bulan harus YYYY-MM.'], 400);
    }
    return $month;
}

try {
    $pdo = database();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $_GET['action'] ?? '';

    if ($method === 'GET' && $action === 'summary') {
        $month = validMonth($_GET['month'] ?? '');
        $startDate = $month . '-01';
        $endDate = (new DateTimeImmutable($startDate))->modify('+1 month')->format('Y-m-d');
        $totals = $pdo->prepare(
            "SELECT type, SUM(amount) AS total FROM transactions
             WHERE transaction_date >= :start AND transaction_date < :end
             GROUP BY type"
        );
        $totals->execute(['start' => $startDate, 'end' => $endDate]);
        $summary = ['income' => 0, 'expense' => 0];
        foreach ($totals->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $summary[$row['type']] = (float) $row['total'];
        }

        $categories = $pdo->prepare(
            "SELECT category, SUM(amount) AS total FROM transactions
             WHERE type = 'expense' AND transaction_date >= :start
             AND transaction_date < :end
             GROUP BY category ORDER BY total DESC"
        );
        $categories->execute(['start' => $startDate, 'end' => $endDate]);

        $budgetRows = $pdo->prepare(
            'SELECT b.category, b.amount AS budget, COALESCE(SUM(t.amount), 0) AS spent
             FROM budgets b LEFT JOIN transactions t
               ON t.category = b.category AND t.type = "expense"
               AND t.transaction_date >= CONCAT(b.month, "-01")
               AND t.transaction_date < DATE_ADD(CONCAT(b.month, "-01"), INTERVAL 1 MONTH)
             WHERE b.month = :month
             GROUP BY b.category, b.amount ORDER BY b.category'
        );
        $budgetRows->execute(['month' => $month]);
        respond([
            'summary' => $summary,
            'categories' => $categories->fetchAll(PDO::FETCH_ASSOC),
            'budgets' => $budgetRows->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    if ($method === 'GET' && $action === 'transactions') {
        $month = validMonth($_GET['month'] ?? '');
        $startDate = $month . '-01';
        $endDate = (new DateTimeImmutable($startDate))->modify('+1 month')->format('Y-m-d');
        $statement = $pdo->prepare(
            'SELECT id, type, amount, category, description, transaction_date
             FROM transactions WHERE transaction_date >= :start
             AND transaction_date < :end
             ORDER BY transaction_date DESC, id DESC'
        );
        $statement->execute(['start' => $startDate, 'end' => $endDate]);
        respond(['transactions' => $statement->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($method === 'POST' && $action === 'transactions') {
        $body = requestBody();
        $type = $body['type'] ?? '';
        $amount = filter_var($body['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        $category = $body['category'] ?? '';
        $description = trim((string) ($body['description'] ?? ''));
        $date = $body['transaction_date'] ?? '';
        $parsedDate = is_string($date) ? DateTime::createFromFormat('!Y-m-d', $date) : false;
        if (!in_array($type, ['income', 'expense'], true) || $amount === false || $amount <= 0 || $amount > 9999999999999 || !in_array($category, CATEGORIES, true)) {
            respond(['error' => 'Jenis, jumlah, atau kategori transaksi tidak valid.'], 422);
        }
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date || strlen($description) > 120) {
            respond(['error' => 'Tanggal atau catatan transaksi tidak valid.'], 422);
        }
        $insert = $pdo->prepare(
            'INSERT INTO transactions (type, amount, category, description, transaction_date)
             VALUES (:type, :amount, :category, :description, :transaction_date)'
        );
        $insert->execute([
            'type' => $type,
            'amount' => number_format((float) $amount, 2, '.', ''),
            'category' => $category,
            'description' => $description,
            'transaction_date' => $date,
        ]);
        respond(['id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'DELETE' && $action === 'transactions') {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            respond(['error' => 'ID transaksi tidak valid.'], 400);
        }
        $delete = $pdo->prepare('DELETE FROM transactions WHERE id = :id');
        $delete->execute(['id' => $id]);
        if ($delete->rowCount() === 0) {
            respond(['error' => 'Transaksi tidak ditemukan.'], 404);
        }
        respond(['deleted' => true]);
    }

    if ($method === 'PUT' && $action === 'budgets') {
        $body = requestBody();
        $month = validMonth($body['month'] ?? '');
        $amounts = $body['budgets'] ?? null;
        if (!is_array($amounts)) {
            respond(['error' => 'Data anggaran tidak valid.'], 422);
        }
        $upsert = $pdo->prepare(
            'INSERT INTO budgets (month, category, amount) VALUES (:month, :category, :amount)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount)'
        );
        $pdo->beginTransaction();
        foreach ($amounts as $category => $amount) {
            $value = filter_var($amount, FILTER_VALIDATE_FLOAT);
            if (!in_array($category, CATEGORIES, true) || $value === false || $value < 0 || $value > 9999999999999) {
                $pdo->rollBack();
                respond(['error' => 'Jumlah anggaran tidak valid.'], 422);
            }
            if ($value > 0) {
                $upsert->execute(['month' => $month, 'category' => $category, 'amount' => number_format((float) $value, 2, '.', '')]);
            } else {
                $delete = $pdo->prepare('DELETE FROM budgets WHERE month = :month AND category = :category');
                $delete->execute(['month' => $month, 'category' => $category]);
            }
        }
        $pdo->commit();
        respond(['saved' => true]);
    }

    respond(['error' => 'Endpoint tidak ditemukan.'], 404);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Dompetin API: ' . $error->getMessage());
    respond(['error' => 'Layanan keuangan sedang bermasalah. Periksa koneksi database dan coba lagi.'], 500);
}
