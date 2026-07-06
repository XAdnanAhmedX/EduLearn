<?php
/**
 * Database connection using mysqli with prepared statements support.
 * Include this file once at the top of every PHP page that needs DB access.
 */

require_once __DIR__ . '/../config/db.php';

// Create mysqli connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Stop execution if connection fails
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

// Use UTF-8 for all queries
mysqli_set_charset($conn, 'utf8mb4');

/**
 * Helper: run a prepared SELECT and return all rows as associative array.
 *
 * @param mysqli $conn
 * @param string $sql    SQL with ? placeholders
 * @param string $types  mysqli bind types (e.g. 'si' = string, int)
 * @param array  $params Values to bind
 * @return array
 */
function db_fetch_all($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }

    if ($types !== '') {
        if (count($params) !== strlen($types)) {
            mysqli_stmt_close($stmt);
            return [];
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }

    mysqli_stmt_close($stmt);
    return $rows;
}

/**
 * Helper: run a prepared SELECT and return one row or null.
 */
function db_fetch_one($conn, $sql, $types = '', $params = [])
{
    $rows = db_fetch_all($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}

/**
 * Helper: run INSERT/UPDATE/DELETE with prepared statement.
 *
 * @return bool Success
 */
function db_execute($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }

    if ($types !== '') {
        if (count($params) !== strlen($types)) {
            mysqli_stmt_close($stmt);
            return false;
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

/**
 * Get last inserted ID after an INSERT.
 */
function db_last_id($conn)
{
    return (int) mysqli_insert_id($conn);
}
