<?php
declare(strict_types=1);

$rest = $GLOBALS['__route']['rest'] ?? '';
$method = http_method();
$pdo = db();

// Check if the user is logged in
if (empty($_SESSION['user_id'])) {
    send_error(401, 'AUTH_REQUIRED');
}

$user_id = (int) $_SESSION['user_id'];
// GET: Display the user's cart
if ($method === 'GET' && $rest === '') {
    $stmt = $pdo->prepare(
        'SELECT c.id, c.product_id, c.qty, p.price
         FROM cart_items c
         JOIN products p ON c.product_id = p.id
         WHERE c.user_id = ?
         ORDER BY c.id'
    );

    $stmt->execute([$user_id]);

    $items = [];
    $total = 0;

    foreach ($stmt->fetchAll() as $row) {
        $subtotal = round($row['price'] * $row['qty'], 2);

        $items[] = [
            'id' => (int) $row['id'],
            'product_id' => (int) $row['product_id'],
            'qty' => (int) $row['qty'],
            'unit_price' => (float) $row['price'],
            'subtotal' => $subtotal
        ];

        $total += $subtotal;
    }

    send_json(200, [
        'data' => $items,
        'total' => round($total, 2)
    ]);
}
// POST: Add a product to the cart
if ($method === 'POST' && $rest === '') {
    $body = json_body();

    $product_id = (int) ($body['product_id'] ?? 0);
    $qty = (int) ($body['qty'] ?? 0);

    if ($product_id < 1) {
        send_error(422, 'VALIDATION', [
            'fields' => ['product_id' => 'required']
        ]);
    }

    if ($qty < 1) {
        send_error(422, 'VALIDATION', [
            'fields' => ['qty' => 'must be >= 1']
        ]);
    }

    $stmt = $pdo->prepare(
        'SELECT id, price FROM products WHERE id = ?'
    );

    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        send_error(404, 'PRODUCT_NOT_FOUND');
    }

    $id = db_insert_and_get_id($pdo, 'cart_items', [
        'user_id' => $user_id,
        'product_id' => $product_id,
        'qty' => $qty
    ]);

    send_json(201, [
        'id' => $id,
        'product_id' => $product_id,
        'qty' => $qty,
        'unit_price' => (float) $product['price'],
        'subtotal' => round($product['price'] * $qty, 2)
    ]);
}
// PATCH: Update product quantity
if ($method === 'PATCH' && preg_match('#^/(\d+)$#', $rest, $matches)) {
    $id = (int) $matches[1];
    $body = json_body();
    $qty = (int) ($body['qty'] ?? 0);

    if ($qty < 1) {
        send_error(422, 'VALIDATION', [
            'fields' => ['qty' => 'must be >= 1']
        ]);
    }

    $stmt = $pdo->prepare(
        'SELECT c.id, c.product_id, p.price
         FROM cart_items c
         JOIN products p ON c.product_id = p.id
         WHERE c.id = ? AND c.user_id = ?'
    );

    $stmt->execute([$id, $user_id]);
    $item = $stmt->fetch();

    if (!$item) {
        send_error(404, 'NOT_FOUND');
    }

    $stmt = $pdo->prepare(
        'UPDATE cart_items SET qty = ?
         WHERE id = ? AND user_id = ?'
    );

    $stmt->execute([$qty, $id, $user_id]);

    send_json(200, [
        'id' => $id,
        'product_id' => (int) $item['product_id'],
        'qty' => $qty,
        'unit_price' => (float) $item['price'],
        'subtotal' => round($item['price'] * $qty, 2)
    ]);
}
// DELETE: Remove a product from the cart
if ($method === 'DELETE' && preg_match('#^/(\d+)$#', $rest, $matches)) {
    $id = (int) $matches[1];

    $stmt = $pdo->prepare(
        'DELETE FROM cart_items
         WHERE id = ? AND user_id = ?'
    );

    $stmt->execute([$id, $user_id]);

    if ($stmt->rowCount() === 0) {
        send_error(404, 'NOT_FOUND');
    }

    send_json(200, ['deleted' => true]);
}

// Handle unknown requests
send_error(404, 'NOT_FOUND');