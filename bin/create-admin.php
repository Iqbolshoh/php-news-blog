<?php
/**
 * Creates (or resets) an admin account from the command line.
 *
 *   php bin/create-admin.php <username> ["Full Name"]
 *
 * The password is read from the ADMIN_PASSWORD environment variable;
 * when it is not set a random one is generated and printed once.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config.php';

$username = strtolower(trim($argv[1] ?? ''));
$name = trim($argv[2] ?? 'Administrator');

if (!preg_match('/^[a-z0-9_.]{3,50}$/', $username)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <username> [\"Full Name\"]\n");
    fwrite(STDERR, "Username: 3-50 characters, letters, digits, dot or underscore.\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD');
$generated = false;
if ($password === false || $password === '') {
    $password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
    $generated = true;
}

$db = new Database();
$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = $db->select('users', 'id', 'username = ?', [$username], 's');

if ($existing) {
    $ok = $db->update('users', ['password' => $hash, 'role' => 'admin'], 'id = ?', [$existing[0]['id']], 'i') !== false;
    $action = 'updated';
} else {
    $ok = $db->insert('users', ['name' => $name, 'username' => $username, 'password' => $hash, 'role' => 'admin']) !== false;
    $action = 'created';
}

if (!$ok) {
    fwrite(STDERR, "Could not save the admin account (see the PHP error log).\n");
    exit(1);
}

echo "Admin '$username' $action.\n";
if ($generated) {
    echo "Generated password: $password\n";
}
