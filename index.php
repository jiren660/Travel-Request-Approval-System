<?php
require_once 'classes/database.php';

// Function to check if database is imported
function isDatabaseImported($conn)
{
    try {
        if (Database::isDemoMode()) {
            return true;
        }
        $stmt = $conn->query("SHOW TABLES LIKE 'users'");
        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        return false;
    }
}

// Function to import SQL file
function importSQLFile($conn, $sqlFile)
{
    try {
        // Read the SQL file
        $sql = file_get_contents($sqlFile);

        if ($sql === false) {
            throw new Exception("Could not read SQL file");
        }

        // Split into individual statements
        $statements = array_filter(
            array_map(
                'trim',
                preg_split('/;[\r\n]+/', $sql)
            )
        );

        // Execute each statement
        foreach ($statements as $statement) {
            if (
                !empty($statement) &&
                !preg_match('/^--/', $statement) &&
                !preg_match('/^\/\*/', $statement)
            ) {
                $conn->exec($statement);
            }
        }

        return true;
    } catch (Exception $e) {
        error_log("SQL Import Error: " . $e->getMessage());
        return false;
    }
}

// Initialize database connection
$db = new Database();
$conn = $db->connect();

// Check if database needs to be imported
if (!isDatabaseImported($conn)) {
    $sqlFile = __DIR__ . '/travelrequestapprovalsystem.sql';

    if (file_exists($sqlFile)) {
        if (importSQLFile($conn, $sqlFile)) {
            // Successfully imported, now redirect
            header('Location: admin/admin.php');
            exit;
        } else {
            die("Error: Could not import database. Please check error logs.");
        }
    } else {
        die("Error: SQL file not found at: " . $sqlFile);
    }
}

// Database already exists, redirect to admin page
header('Location: admin/admin.php');
exit;
