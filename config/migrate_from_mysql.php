<?php
/**
 * One-time migration: copies the existing XAMPP/MySQL data
 * (database: campus_complaint_db) into the SQLite database.
 *
 * Usage (from the project root):
 *   C:\xampp\php\php.exe config\migrate_from_mysql.php
 *
 * This script is CLI-only. Running it rebuilds the SQLite tables and
 * replaces their contents with the current MySQL data.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This migration script can only be run from the command line.\n");
}

require_once __DIR__ . '/database.php';

$mysqlHost = 'localhost';
$mysqlUser = 'root';
$mysqlPass = '';
$mysqlName = 'campus_complaint_db';

$mysql = new mysqli($mysqlHost, $mysqlUser, $mysqlPass, $mysqlName);

if ($mysql->connect_error) {
    fwrite(STDERR, 'MySQL connection failed: ' . $mysql->connect_error . PHP_EOL);
    exit(1);
}

$mysql->set_charset('utf8mb4');

echo "Connected to MySQL database: {$mysqlName}" . PHP_EOL;

// Rebuild the SQLite schema from scratch.
$conn->query('PRAGMA foreign_keys = OFF');

$dropOrder = array(
    'complaint_feedback',
    'complaint_updates',
    'complaint_assignments',
    'complaints',
    'categories',
    'users',
    'departments',
);

foreach ($dropOrder as $table) {
    if ($conn->query("DROP TABLE IF EXISTS {$table}") === false) {
        fwrite(STDERR, "Unable to drop table {$table}: {$conn->error}" . PHP_EOL);
        exit(1);
    }
}

$conn->query('PRAGMA foreign_keys = ON');

initialize_sqlite_schema($conn);

echo 'SQLite schema created: ' . $dbPath . PHP_EOL;

/**
 * Copies every row of a MySQL table into SQLite.
 */
function copy_table(
    mysqli $mysql,
    PDO $pdo,
    $table,
    array $columns,
    $transform = null
) {
    $result = $mysql->query("SELECT * FROM `{$table}`");

    if (!$result) {
        throw new RuntimeException("Unable to read MySQL table {$table}");
    }

    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $columnList = implode(', ', $columns);

    $stmt = $pdo->prepare(
        "INSERT INTO {$table} ({$columnList}) VALUES ({$placeholders})"
    );

    $copied = 0;

    while ($row = $result->fetch_assoc()) {
        if ($transform !== null) {
            $row = $transform($row);
        }

        $values = array();

        foreach ($columns as $column) {
            $values[] = array_key_exists($column, $row) ? $row[$column] : null;
        }

        $stmt->execute($values);
        $copied++;
    }

    return $copied;
}

$pdo = $conn->pdo();

$copied = array();

try {
    // departments
    $copied['departments'] = copy_table(
        $mysql,
        $pdo,
        'departments',
        array('department_id', 'department_name')
    );

    // users (repair the corrupted NUL-only admin name)
    $copied['users'] = copy_table(
        $mysql,
        $pdo,
        'users',
        array(
            'user_id',
            'name',
            'email',
            'password',
            'role',
            'department_id',
            'created_at',
        ),
        function (array $row) {
            if (trim($row['name'], "\0 \t\n\r") === '') {
                $row['name'] = $row['role'] === 'admin'
                    ? 'Administrator'
                    : ucfirst($row['role']);
            }

            return $row;
        }
    );

    // categories
    $copied['categories'] = copy_table(
        $mysql,
        $pdo,
        'categories',
        array('category_id', 'category_name', 'department_id')
    );

    // complaints
    $copied['complaints'] = copy_table(
        $mysql,
        $pdo,
        'complaints',
        array(
            'complaint_id',
            'user_id',
            'category_id',
            'department_id',
            'title',
            'description',
            'priority',
            'status',
            'created_at',
            'evidence',
        )
    );

    // complaint_assignments
    $copied['complaint_assignments'] = copy_table(
        $mysql,
        $pdo,
        'complaint_assignments',
        array('assignment_id', 'complaint_id', 'staff_id', 'assigned_by', 'assigned_at')
    );

    // complaint_updates
    $copied['complaint_updates'] = copy_table(
        $mysql,
        $pdo,
        'complaint_updates',
        array(
            'update_id',
            'complaint_id',
            'updated_by',
            'old_status',
            'new_status',
            'remarks',
            'updated_at',
        )
    );

    // complaint_feedback
    $copied['complaint_feedback'] = copy_table(
        $mysql,
        $pdo,
        'complaint_feedback',
        array(
            'feedback_id',
            'complaint_id',
            'student_id',
            'rating',
            'comments',
            'submitted_at',
        )
    );
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo PHP_EOL . 'Rows copied:' . PHP_EOL;

foreach ($copied as $table => $count) {
    echo "  {$table}: {$count}" . PHP_EOL;
}

echo PHP_EOL . 'Migration completed successfully.' . PHP_EOL;
