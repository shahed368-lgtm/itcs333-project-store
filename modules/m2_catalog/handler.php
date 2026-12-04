<?php
declare(strict_types=1);

function format_product(array $row): array
{
    return [
        'id'          => (int) $row['id'],
        'category_id' => (int) $row['category_id'],
        'name'        => (string) $row['name'],
        'price'       => (float) $row['price'],
        'stock'       => (int) $row['stock'],
    ];
}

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

if (preg_match('#^products/(\d+)$#', $rest, $matches)) {
    $stmt = db()->prepare('SELECT id, category_id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([(int) $matches[1]]);
    $row = $stmt->fetch();

    if ($row === false) {
        send_error(404, 'NOT_FOUND');
    }

    send_json(200, format_product($row));
}

send_error(404, 'NOT_FOUND');