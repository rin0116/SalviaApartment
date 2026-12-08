<?php

require_once dirname(dirname(__DIR__)) . '/config/bootstrap.php';

$db = Database::getInstance();
$conn = $db->getConnection();

$result = $conn->query('SELECT id, password FROM users');

if (!$result) {
    fwrite(STDERR, "Unable to read users.\n");
    exit(1);
}

$hashes = [];
$skipped = 0;

while ($row = $result->fetch_assoc()) {
    $stored = (string) $row['password'];

    if (!empty(password_get_info($stored)['algo'])) {
        $skipped++;
        continue;
    }

    $hashes[(int) $row['id']] = password_hash($stored, PASSWORD_DEFAULT);
}

$result->free();

$hashed = 0;
$db->begin();

try {
    $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');

    if (!$stmt) {
        throw new RuntimeException('Unable to prepare password update.');
    }

    foreach ($hashes as $id => $hash) {
        $stmt->bind_param('si', $hash, $id);

        if (!$stmt->execute()) {
            throw new RuntimeException('Unable to update password for user ' . $id);
        }

        $hashed++;
    }

    $stmt->close();
    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    fwrite(STDERR, 'Password migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Password migration complete: {$hashed} hashed, {$skipped} already hashed.\n";
