<?php
header('Content-Type: application/json; charset=utf-8');//сообщает браузеру что ответ передаеться в формате json
header('Cache-Control: no-cache, no-store, must-revalidate');//запрещает кэширование
header('Access-Control-Allow-Origin: *');//разрешает кросс-домены(для js)

require_once '../config.php';

$sort = $_GET['sort'] ?? '';//тип сортировки, ? передает пустую естроку если параметр пуст
$categoryID = $_GET['category'] ?? '';


$sql = "SELECT * FROM products";//выборка всех товаров
$params = [];//массив для параметров запроса

// Фильтрация по категории

if (!empty($categoryID)) {
    $sql .= " WHERE category_id = ?";
    $params[] = $categoryID;
}

// Сортировка
$allowedSort = ['price_asc', 'price_desc'];
if (in_array($sort, $allowedSort)) {
    $direction = ($sort === 'price_asc') ? 'ASC' : 'DESC';
    $sql .= " ORDER BY price $direction";
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productsRaw = $stmt->fetchAll();
} catch (PDOException $e) {

    http_response_code(500);
    echo json_encode(['error' => 'Database error while fetching products']);
    exit;
}

// Обработка товаров через цикл
$products = [];
if (empty($productsRaw)) {
    http_response_code(404);
    $products = ['error' => 'Product not found'];
} else {
    foreach ($productsRaw as $product) {
        $products[] = [
            'id'          => $product['id'],
            'category_id' => $product['category_id'],
            'name'        => $product['name'],
            'price'       => 

number_format($product['price'], 2, '.', ''), // Форматируем цену
            'description' => $product['description'] ?? 'Нет описания'
        ];
    }
}

// Получение категорий
try {
    $stmtCat = $pdo->query("SELECT * FROM categories");
    $categories = $stmtCat->fetchAll();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error while fetching categories']);
    exit;
}

$response = [
    'products'   => $products,
    'categories' => $categories
];

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
