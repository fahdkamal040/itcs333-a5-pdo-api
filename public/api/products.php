<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

function respond($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getProduct($pdo, $id)
{
    $stmt = $pdo->prepare(
        'SELECT * FROM products WHERE id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

if ($method === 'GET') {
    if ($id !== null) {
        $product = getProduct($pdo, $id);

        if (!$product) {
            respond(['error' => 'not found'], 404);
        }

        respond($product);
    }

    $stmt = $pdo->prepare(
        'SELECT * FROM products ORDER BY id'
    );
    $stmt->execute();
    respond($stmt->fetchAll());
}

if ($method === 'POST' || $method === 'PUT') {

    if ($method === 'PUT') {
        if ($id === null || !getProduct($pdo, $id)) {
            respond(['error' => 'not found'], 404);
        }
    }

    $data = json_decode(
        file_get_contents('php://input'), true
    );

    if (!is_array($data)) {
        $data = [];
    }

    $name = $data['name'] ?? null;
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $errors = [];

    if (!is_string($name) ||
        strlen(trim($name)) < 1 ||
        strlen(trim($name)) > 100) {
        $errors['name'] = 'Invalid name';
    }

    if ((!is_int($price) && !is_float($price)) ||
        $price < 0) {
        $errors['price'] = 'Invalid price';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Invalid stock';
    }

    if ($errors) {
        respond([
            'error' => 'validation',
            'fields' => $errors
        ], 422);
    }

    $name = trim($name);

    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            'INSERT INTO products (name, price, stock)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([$name, $price, $stock]);

        $newId = $pdo->lastInsertId();

        respond(getProduct($pdo, $newId), 201);
    }

    $stmt = $pdo->prepare(
        'UPDATE products
         SET name = ?, price = ?, stock = ?
         WHERE id = ?'
    );

    $stmt->execute([$name, $price, $stock, $id]);

    respond(getProduct($pdo, $id));
}

if ($method === 'DELETE') {
    if ($id === null) {
        respond(['error' => 'not found'], 404);
    }

    $stmt = $pdo->prepare(
        'DELETE FROM products WHERE id = ?'
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        respond(['error' => 'not found'], 404);
    }

    respond(['deleted' => true]);
}

respond(['error' => 'method not allowed'], 405);