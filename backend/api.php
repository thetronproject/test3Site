<?php
/**
 * api.php — test3 site backend
 * Single entry point for all API requests.
 * Database: SQLite via PDO, stored at ../database/app.db
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

define('DB_PATH', __DIR__ . '/../database/app.db');

// ── Database connection ────────────────────────────────────────────────────
function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        initSchema($pdo);
    }
    return $pdo;
}

function initSchema(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS items (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT    NOT NULL,
            description TEXT    NOT NULL DEFAULT '',
            created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
        )
    ");

    // Seed with placeholder rows if the table is empty
    $count = $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
    if ($count == 0) {
        $pdo->exec("
            INSERT INTO items (name, description) VALUES
            ('Placeholder Item 1', 'This is a sample item stored in SQLite.'),
            ('Placeholder Item 2', 'Edit api.php to add real data operations.')
        ");
    }
}

// ── Router ─────────────────────────────────────────────────────────────────
$action = $_GET['action'] ?? 'status';

try {
    switch ($action) {
        case 'status':
            echo json_encode([
                'status'  => 'ok',
                'message' => 'API is running. Database connected.',
                'time'    => date('Y-m-d H:i:s'),
            ]);
            break;

        case 'items':
            $db    = getDb();
            $rows  = $db->query('SELECT * FROM items ORDER BY id')->fetchAll();
            echo json_encode(['items' => $rows]);
            break;

        case 'create_item':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            $body = json_decode(file_get_contents('php://input'), true) ?? [];
            $name = trim($body['name'] ?? '');
            $desc = trim($body['description'] ?? '');
            if ($name === '') {
                http_response_code(400);
                echo json_encode(['error' => 'name is required']);
                break;
            }
            $db   = getDb();
            $stmt = $db->prepare('INSERT INTO items (name, description) VALUES (?, ?)');
            $stmt->execute([$name, $desc]);
            echo json_encode(['id' => $db->lastInsertId(), 'created' => true]);
            break;

        default:
            http_response_code(404);
            echo json_encode(['error' => "Unknown action: $action"]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
