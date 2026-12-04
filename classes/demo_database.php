<?php

/**
 * SQLite-backed PDO wrapper and seeder for UI/UX Demo Mode (no external MySQL required).
 */
class DemoSqlitePDO extends PDO
{
    public function __construct(string $dsn)
    {
        parent::__construct($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->sqliteCreateFunction('NOW', static fn(): string => date('Y-m-d H:i:s'), 0);
        $this->sqliteCreateFunction('YEAR', static fn($d): ?int => $d ? (int) date('Y', strtotime((string) $d)) : null, 1);
        $this->sqliteCreateFunction('MONTH', static fn($d): ?int => $d ? (int) date('n', strtotime((string) $d)) : null, 1);
        $this->sqliteCreateFunction('CONCAT', static function (...$parts): string {
            return implode('', array_map(static fn($v): string => (string) ($v ?? ''), $parts));
        }, -1);
    }

    private function translateSql(string $sql): string
    {
        if (preg_match("/^\\s*SHOW\\s+TABLES\\s+LIKE\\s+'([^']+)'\\s*;?\\s*$/i", $sql, $m)) {
            $table = str_replace("'", "''", $m[1]);
            return "SELECT name FROM sqlite_master WHERE type='table' AND name='{$table}'";
        }
        return $sql;
    }

    #[\ReturnTypeWillChange]
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare($this->translateSql($query), $options);
    }

    #[\ReturnTypeWillChange]
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $translated = $this->translateSql($query);
        if ($fetchMode === null) {
            return parent::query($translated);
        }
        return parent::query($translated, $fetchMode, ...$fetchModeArgs);
    }
}

class DemoDatabase
{
    private static ?PDO $instance = null;

    public static function connect(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $dbPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'travel_demo_v1.sqlite';
        $pdo = new DemoSqlitePDO('sqlite:' . $dbPath);
        $pdo->exec('PRAGMA foreign_keys = ON');

        $exists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
        if (!$exists) {
            self::seed($pdo);
        }

        self::$instance = $pdo;
        return $pdo;
    }

    private static function seed(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE roles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE departments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE subjects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                description TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE expense_types (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                description TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT NOT NULL,
                middle_name TEXT,
                last_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                department_id INTEGER,
                role_id INTEGER,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE travel_request (
                request_id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                subject_id INTEGER NOT NULL,
                destination TEXT NOT NULL,
                purpose TEXT,
                start_date TEXT NOT NULL,
                end_date TEXT NOT NULL,
                total_cost REAL NOT NULL DEFAULT 0.00,
                approved_budget REAL,
                remarks TEXT,
                status TEXT NOT NULL DEFAULT 'pending',
                handled_by INTEGER,
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                handled_at TEXT,
                updated_at TEXT DEFAULT (datetime('now'))
            );

            CREATE TABLE travel_expense (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                request_id INTEGER NOT NULL,
                expense_type_id INTEGER NOT NULL,
                amount REAL NOT NULL DEFAULT 0.00,
                note TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                message TEXT NOT NULL,
                link TEXT,
                is_read INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            );

            CREATE TABLE password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                created_at TEXT DEFAULT (datetime('now'))
            );
        ");

        $pdo->exec("
            INSERT INTO roles (id, name) VALUES
            (1, 'admin'),
            (2, 'user');

            INSERT INTO departments (id, name) VALUES
            (11, 'CS Computer Science'),
            (12, 'IT Information Technology'),
            (13, 'ACT Associate in Computer Technology');

            INSERT INTO subjects (id, name, description) VALUES
            (1, 'Seminar', 'Attendance to external seminar'),
            (2, 'Conference', 'External conference attendance'),
            (3, 'Field Inspection', 'On-site inspection or survey'),
            (4, 'Travel for Purchase', 'Travel for procurement or purchase'),
            (5, 'Hackathon/Competitions', 'Participation in academic or programming competitions'),
            (6, 'Research Trip', 'Travel related to faculty/student research projects'),
            (7, 'Community Outreach', 'College-organized outreach or extension activities');

            INSERT INTO expense_types (id, name, description) VALUES
            (1, 'Transportation', 'Bus, flight, or ride-share fares for official trips'),
            (2, 'Meals', 'Meals during official trips'),
            (3, 'Lodging', 'Hotels, dorm accommodations, or hostels'),
            (4, 'Per diem', 'Daily allowance'),
            (5, 'Miscellaneous', 'Other minor approved expenses for trips'),
            (6, 'Registration Fees', 'Conference or seminar registration'),
            (7, 'Supplies', 'Academic materials, lab kits, or other necessary supplies');
        ");

        $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
        $userPass = password_hash('user123', PASSWORD_BCRYPT);

        $stmtUser = $pdo->prepare(
            "INSERT INTO users (id, first_name, middle_name, last_name, email, username, password, department_id, role_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtUser->execute([1, 'System', '', 'Admin', 'admin@gmail.com', 'Administrator', $adminPass, 11, 1]);
        $stmtUser->execute([2, 'Kim', '', 'Natividad', 'kimnatividad.com@gmail.com', 'kim', $userPass, 11, 2]);
        $stmtUser->execute([3, 'Juan', 'M.', 'Dela Cruz', 'juan@gmail.com', 'juandc', $userPass, 12, 2]);

        $y = date('Y');
        $m = date('m');
        $futureStart1 = date('Y-m-d', strtotime('+7 days'));
        $futureEnd1 = date('Y-m-d', strtotime('+10 days'));
        $futureStart2 = date('Y-m-d', strtotime('+14 days'));
        $futureEnd2 = date('Y-m-d', strtotime('+16 days'));

        $stmtReq = $pdo->prepare(
            "INSERT INTO travel_request
            (request_id, user_id, subject_id, destination, purpose, start_date, end_date, total_cost, approved_budget, remarks, status, handled_by, created_at, handled_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmtReq->execute([1, 2, 2, 'Manila Convention Center', 'Annual IT & CS Research Conference', $futureStart1, $futureEnd1, 8500.00, 8500.00, 'Approved for official travel.', 'approved', 1, "{$y}-02-12 09:30:00", "{$y}-02-13 14:00:00"]);
        $stmtReq->execute([2, 2, 5, 'Cebu City', 'National Collegiate Hackathon Finals', $futureStart2, $futureEnd2, 12400.00, null, null, 'pending', null, "{$y}-{$m}-02 10:15:00", null]);
        $stmtReq->execute([3, 3, 1, 'Davao City', 'Cybersecurity & Cloud Architecture Seminar', $futureStart1, $futureEnd1, 6200.00, 6000.00, 'Approved with adjusted lodging cap.', 'approved', 1, "{$y}-05-18 11:20:00", "{$y}-05-19 16:45:00"]);
        $stmtReq->execute([4, 2, 6, 'Los Banos, Laguna', 'Collaborative AI Research Fieldwork', $futureStart2, $futureEnd2, 4300.00, null, null, 'pending', null, "{$y}-{$m}-04 08:45:00", null]);
        $stmtReq->execute([5, 3, 3, 'Iloilo City', 'Partner Campus Lab Inspection', '2026-03-10', '2026-03-12', 5100.00, null, 'Rescheduled due to event postponement.', 'rejected', 1, "{$y}-03-01 13:10:00", "{$y}-03-02 10:00:00"]);
        $stmtReq->execute([6, 2, 7, 'Zamboanga del Sur', 'Community Digital Literacy Outreach', '2026-04-15', '2026-04-16', 2500.00, null, 'Cancelled by requester.', 'cancelled', null, "{$y}-04-05 15:00:00", null]);

        $stmtExp = $pdo->prepare(
            "INSERT INTO travel_expense (request_id, expense_type_id, amount) VALUES (?, ?, ?)"
        );
        $stmtExp->execute([1, 1, 3500.00]);
        $stmtExp->execute([1, 3, 3000.00]);
        $stmtExp->execute([1, 2, 2000.00]);
        $stmtExp->execute([2, 1, 6400.00]);
        $stmtExp->execute([2, 3, 4000.00]);
        $stmtExp->execute([2, 6, 2000.00]);
        $stmtExp->execute([3, 1, 3200.00]);
        $stmtExp->execute([3, 2, 1500.00]);
        $stmtExp->execute([3, 3, 1500.00]);
        $stmtExp->execute([4, 1, 2300.00]);
        $stmtExp->execute([4, 2, 2000.00]);
        $stmtExp->execute([5, 1, 3100.00]);
        $stmtExp->execute([5, 4, 2000.00]);
        $stmtExp->execute([6, 1, 1500.00]);
        $stmtExp->execute([6, 7, 1000.00]);

        $stmtNotif = $pdo->prepare(
            "INSERT INTO notifications (user_id, message, link, is_read, created_at) VALUES (?, ?, ?, ?, ?)"
        );
        $stmtNotif->execute([1, 'New travel request submitted by kim.', 'admin/viewrequest.php?id=2', 0, "{$y}-{$m}-02 10:15:00"]);
        $stmtNotif->execute([1, 'New travel request submitted by kim.', 'admin/viewrequest.php?id=4', 0, "{$y}-{$m}-04 08:45:00"]);
        $stmtNotif->execute([2, 'Your travel request to Manila Convention Center has been approved!', 'viewrequest.php?id=1', 0, "{$y}-02-13 14:00:00"]);
    }
}
