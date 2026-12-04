<?php
declare(strict_types=1);

$rest = trim($GLOBALS['__route']['rest'] ?? '', '/');

if (http_method() !== 'GET') {
    send_error(405, 'METHOD_NOT_ALLOWED');
}

if ($rest === 'categories') {
    $stmt = db()->prepare('SELECT id, name FROM categories ORDER BY id');
    $stmt->execute();

    $categories = [];
    foreach ($stmt->fetchAll() as $row) {
        $categories[] = [
            'id'   => (int) $row['id'],
            'name' => (string) $row['name'],
        ];
    }

    send_json(200, ['data' => $categories]);
}

send_error(404, 'NOT_FOUND');