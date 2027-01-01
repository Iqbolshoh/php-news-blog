<?php
// Database settings come from the environment; the defaults match a local XAMPP/MAMP setup.
define("DB_SERVER", getenv('DB_HOST') ?: "localhost");
define("DB_USERNAME", getenv('DB_USERNAME') ?: "root");
define("DB_PASSWORD", getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : "");
define("DB_NAME", getenv('DB_NAME') ?: "news_db");

class Database
{
    private $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->conn = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

        if ($this->conn->connect_error) {
            // Log the real reason, never show it to visitors.
            error_log("Database connection error: " . $this->conn->connect_error);
            http_response_code(500);
            exit("Database connection error. Please try again later.");
        }

        $this->conn->set_charset('utf8mb4');
    }

    public function __destruct()
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    public function executeQuery($sql, $params = [], $types = "")
    {
        $result = $this->conn->prepare($sql);

        if (!$result) {
            error_log("SQL error: " . $this->conn->error);
            return "SQL error";
        }

        if ($params) {
            $result->bind_param($types, ...$params);
        }

        if (!$result->execute()) {
            error_log("Execution error: " . $result->error);
            return "Execution error";
        }

        return $result;
    }

    public function select($table, $columns = "*", $condition = "", $params = [], $types = "", $order = "")
    {
        $sql = "SELECT $columns FROM $table" . ($condition ? " WHERE $condition" : "") . ($order ? " ORDER BY $order" : "");
        $result = $this->executeQuery($sql, $params, $types);

        if (is_string($result)) {
            return [];
        }

        return $result->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Returns the new row id, or false on failure. */
    public function insert($table, $data)
    {
        $keys = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO $table ($keys) VALUES ($placeholders)";
        $types = str_repeat('s', count($data));

        $result = $this->executeQuery($sql, array_values($data), $types);
        if (is_string($result)) {
            return false;
        }

        return $this->conn->insert_id;
    }

    /** Returns the number of changed rows (0 when nothing changed), or false on failure. */
    public function update($table, $data, $condition = "", $params = [], $types = "")
    {
        $set = implode(", ", array_map(function ($k) {
            return "$k = ?";
        }, array_keys($data)));
        $sql = "UPDATE $table SET $set" . ($condition ? " WHERE $condition" : "");
        $types = str_repeat('s', count($data)) . $types;

        $result = $this->executeQuery($sql, array_merge(array_values($data), $params), $types);
        if (is_string($result)) {
            return false;
        }

        return $this->conn->affected_rows;
    }

    /** Returns the number of deleted rows, or false on failure. */
    public function delete($table, $condition = "", $params = [], $types = "")
    {
        $sql = "DELETE FROM $table" . ($condition ? " WHERE $condition" : "");

        $result = $this->executeQuery($sql, $params, $types);
        if (is_string($result)) {
            return false;
        }

        return $this->conn->affected_rows;
    }
}

/** Per-session CSRF token for every state-changing request. */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_valid()
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Starts a fresh session id for a signed-in user (prevents session fixation). */
function sign_in(array $user)
{
    session_regenerate_id(true);
    $_SESSION['loggedin'] = true;
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'username' => $user['username'],
        'role' => $user['role'],
    ];
    unset($_SESSION['csrf_token']);
}

/** Sends a signed-in user to the page of their role. */
function redirect_by_role($base)
{
    $role = $_SESSION['user']['role'] ?? '';
    header('Location: ' . $base . ($role === 'admin' ? 'admin/' : ''));
    exit;
}
