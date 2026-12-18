<?php
/**
 * SQLite database connection (ported from MySQL/XAMPP).
 *
 * The classes below keep the mysqli-style API used across the project
 * ($conn->prepare, bind_param, execute, get_result, fetch_assoc, ...)
 * but run everything on a local SQLite database file.
 */

class SQLiteResult
{
    public $num_rows;
    private $rows;
    private $pos = 0;

    public function __construct(array $rows)
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc()
    {
        if ($this->pos < count($this->rows)) {
            return $this->rows[$this->pos++];
        }

        return null;
    }
}

class SQLiteStmt
{
    private $pdoStmt;
    private $conn;
    private $params = array();
    private $storedRows = null;

    public $num_rows = null;
    public $affected_rows = 0;

    public function __construct(PDOStatement $pdoStmt, SQLiteConn $conn)
    {
        $this->pdoStmt = $pdoStmt;
        $this->conn = $conn;
    }

    /**
     * mysqli-style bind_param: first argument is the type string,
     * the remaining arguments are the values (passed by reference).
     */
    public function bind_param($types, &...$vars)
    {
        $this->params = array();

        foreach ($vars as &$value) {
            $this->params[] = &$value;
        }

        unset($value);

        return true;
    }

    public function execute()
    {
        $this->storedRows = null;
        $this->num_rows = null;
        $this->affected_rows = 0;

        try {
            $ok = $this->pdoStmt->execute($this->params);

            if ($ok) {
                $this->affected_rows = $this->pdoStmt->rowCount();
                $this->conn->insert_id = (int) $this->conn->pdo()->lastInsertId();
            } else {
                $info = $this->pdoStmt->errorInfo();
                $this->conn->error = $info[2] ?? 'Unknown error';
            }

            return $ok;
        } catch (Throwable $e) {
            $this->conn->error = $e->getMessage();

            return false;
        }
    }

    /**
     * Buffers the result set so num_rows can be read (mirrors mysqli).
     */
    public function store_result()
    {
        try {
            $this->storedRows = $this->pdoStmt->fetchAll(PDO::FETCH_ASSOC);
            $this->num_rows = count($this->storedRows);

            return true;
        } catch (Throwable $e) {
            $this->conn->error = $e->getMessage();
            $this->storedRows = array();
            $this->num_rows = 0;

            return false;
        }
    }

    public function get_result()
    {
        if ($this->storedRows !== null) {
            return new SQLiteResult($this->storedRows);
        }

        try {
            $rows = $this->pdoStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $rows = array();
        }

        return new SQLiteResult($rows ?: array());
    }

    public function close()
    {
        $this->pdoStmt = null;
        $this->params = array();
        $this->storedRows = null;

        return true;
    }
}

class SQLiteConn
{
    private $pdoHandle;

    public $insert_id = 0;
    public $connect_error = null;
    public $error = '';

    public function __construct($dbPath)
    {
        $this->pdoHandle = new PDO('sqlite:' . $dbPath);
        $this->pdoHandle->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdoHandle->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdoHandle->exec('PRAGMA foreign_keys = ON;');
    }

    public function pdo()
    {
        return $this->pdoHandle;
    }

    public function prepare($sql)
    {
        try {
            $stmt = $this->pdoHandle->prepare($sql);

            return new SQLiteStmt($stmt, $this);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();

            return false;
        }
    }

    public function query($sql)
    {
        try {
            $trimmed = ltrim($sql);

            if (preg_match('/^(SELECT|PRAGMA|WITH)\b/i', $trimmed)) {
                $stmt = $this->pdoHandle->query($sql);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                return new SQLiteResult($rows ?: array());
            }

            $this->pdoHandle->exec($sql);
            $this->insert_id = (int) $this->pdoHandle->lastInsertId();

            return true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();

            return false;
        }
    }

    public function begin_transaction()
    {
        return $this->pdoHandle->beginTransaction();
    }

    public function commit()
    {
        return $this->pdoHandle->commit();
    }

    public function rollback()
    {
        return $this->pdoHandle->rollBack();
    }

    public function set_charset($charset)
    {
        // SQLite is UTF-8 by default; nothing to do.
        return true;
    }

    public function close()
    {
        $this->pdoHandle = null;

        return true;
    }
}

function initialize_sqlite_schema(SQLiteConn $conn)
{
    $conn->query("CREATE TABLE IF NOT EXISTS departments (
        department_id INTEGER PRIMARY KEY AUTOINCREMENT,
        department_name TEXT NOT NULL UNIQUE
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS users (
        user_id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'student'
            CHECK(role IN ('student', 'admin', 'staff')),
        department_id INTEGER NULL,
        created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS categories (
        category_id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_name TEXT NOT NULL,
        department_id INTEGER NOT NULL,
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS complaints (
        complaint_id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        category_id INTEGER NOT NULL,
        department_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        description TEXT NOT NULL,
        priority TEXT NOT NULL DEFAULT 'Medium'
            CHECK(priority IN ('Low', 'Medium', 'High', 'Critical')),
        status TEXT NOT NULL DEFAULT 'Submitted'
            CHECK(status IN ('Submitted', 'Under Review', 'Assigned',
                             'In Progress', 'Resolved', 'Closed', 'Rejected')),
        created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
        evidence TEXT NULL,
        FOREIGN KEY (user_id) REFERENCES users(user_id),
        FOREIGN KEY (category_id) REFERENCES categories(category_id),
        FOREIGN KEY (department_id) REFERENCES departments(department_id)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS complaint_assignments (
        assignment_id INTEGER PRIMARY KEY AUTOINCREMENT,
        complaint_id INTEGER NOT NULL UNIQUE,
        staff_id INTEGER NOT NULL,
        assigned_by INTEGER NOT NULL,
        assigned_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
        FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
        FOREIGN KEY (staff_id) REFERENCES users(user_id),
        FOREIGN KEY (assigned_by) REFERENCES users(user_id)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS complaint_updates (
        update_id INTEGER PRIMARY KEY AUTOINCREMENT,
        complaint_id INTEGER NOT NULL,
        updated_by INTEGER NOT NULL,
        old_status TEXT NULL,
        new_status TEXT NULL,
        remarks TEXT NULL,
        updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
        FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
        FOREIGN KEY (updated_by) REFERENCES users(user_id)
    )");

    $conn->query("CREATE TABLE IF NOT EXISTS complaint_feedback (
        feedback_id INTEGER PRIMARY KEY AUTOINCREMENT,
        complaint_id INTEGER NOT NULL UNIQUE,
        student_id INTEGER NOT NULL,
        rating INTEGER NOT NULL,
        comments TEXT NULL,
        submitted_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
        FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
        FOREIGN KEY (student_id) REFERENCES users(user_id)
    )");

    $conn->query("CREATE INDEX IF NOT EXISTS idx_complaints_user
        ON complaints(user_id)");
    $conn->query("CREATE INDEX IF NOT EXISTS idx_complaints_category
        ON complaints(category_id)");
    $conn->query("CREATE INDEX IF NOT EXISTS idx_complaints_department
        ON complaints(department_id)");
    $conn->query("CREATE INDEX IF NOT EXISTS idx_assignments_staff
        ON complaint_assignments(staff_id)");
    $conn->query("CREATE INDEX IF NOT EXISTS idx_updates_complaint
        ON complaint_updates(complaint_id)");
    $conn->query("CREATE INDEX IF NOT EXISTS idx_feedback_student
        ON complaint_feedback(student_id)");
}

function seed_sqlite_data(SQLiteConn $conn)
{
    $deptCount = $conn->query("SELECT COUNT(*) AS c FROM departments")->fetch_assoc();

    if ((int) ($deptCount['c'] ?? 0) === 0) {
        $departments = array(
            'Maintenance',
            'IT Department',
            'Hostel Administration',
            'Library',
            'Academic Facilities',
        );

        $stmt = $conn->prepare(
            "INSERT INTO departments (department_name) VALUES (?)"
        );

        foreach ($departments as $department) {
            $stmt->bind_param('s', $department);
            $stmt->execute();
        }

        $stmt->close();
    }

    $categoryCount = $conn->query("SELECT COUNT(*) AS c FROM categories")->fetch_assoc();

    if ((int) ($categoryCount['c'] ?? 0) === 0) {
        $rows = $conn->query(
            "SELECT department_id, department_name FROM departments"
        );

        $departmentMap = array();

        while ($row = $rows->fetch_assoc()) {
            $departmentMap[$row['department_name']] = (int) $row['department_id'];
        }

        $categories = array(
            array('Electrical Issues', 'Maintenance'),
            array('Internet and Wi-Fi', 'IT Department'),
            array('Hostel Issues', 'Hostel Administration'),
            array('Library Issues', 'Library'),
            array('Classroom Issues', 'Academic Facilities'),
        );

        $stmt = $conn->prepare(
            "INSERT INTO categories (category_name, department_id) VALUES (?, ?)"
        );

        foreach ($categories as $category) {
            $departmentId = $departmentMap[$category[1]] ?? null;

            if ($departmentId !== null) {
                $categoryName = $category[0];
                $stmt->bind_param('si', $categoryName, $departmentId);
                $stmt->execute();
            }
        }

        $stmt->close();
    }

    $adminCount = $conn->query(
        "SELECT COUNT(*) AS c FROM users WHERE role = 'admin'"
    )->fetch_assoc();

    if ((int) ($adminCount['c'] ?? 0) === 0) {
        $name = 'Administrator';
        $email = 'admin@campus.com';
        $password = password_hash('admin@123', PASSWORD_DEFAULT);
        $role = 'admin';

        $stmt = $conn->prepare(
            "INSERT INTO users (name, email, password, role, department_id)
             VALUES (?, ?, ?, ?, NULL)"
        );

        $stmt->bind_param('ssss', $name, $email, $password, $role);
        $stmt->execute();
        $stmt->close();
    }
}

$dbPath = __DIR__ . DIRECTORY_SEPARATOR . 'campus_complaint.db';

try {
    $conn = new SQLiteConn($dbPath);

    $hasSchema = false;
    $schemaCheck = $conn->query(
        "SELECT name FROM sqlite_master
         WHERE type = 'table' AND name = 'users'"
    );

    if ($schemaCheck && $schemaCheck->num_rows > 0) {
        $hasSchema = true;
    }

    if (!$hasSchema) {
        initialize_sqlite_schema($conn);
        seed_sqlite_data($conn);
    }
} catch (Throwable $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}
