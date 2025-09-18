<?php
// Настройка вывода ошибок
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/xml; charset=utf-8');

// Параметры подключения
$host = "localhost";
$port = "5432";
$dbname = "apple_bazar";
$user = "postgres";
$password = "1234";

try {
    // Подключение к PostgreSQL
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Получаем данные о товарах (используем столбец category из products)
    $stmt = $pdo->query("
        SELECT 
            id, 
            name, 
            base_price, 
            description,
            category  -- Используем столбец category из таблицы products
        FROM products
        LIMIT 100
    ");
    
    // Создаем XML
    $xml = new DOMDocument('1.0', 'UTF-8');
    $xml->formatOutput = true;
    
    $root = $xml->createElement('products');
    $xml->appendChild($root);

    while ($product = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $item = $xml->createElement('product');
        $item->setAttribute('id', $product['id']);
        
        $item->appendChild($xml->createElement('name', htmlspecialchars($product['name'])));
        $item->appendChild($xml->createElement('price', $product['base_price']));
        $item->appendChild($xml->createElement('category', htmlspecialchars($product['category'])));
        
        $desc = $xml->createElement('description');
        $desc->appendChild($xml->createCDATASection($product['description'] ?? ''));
        $item->appendChild($desc);
        
        $root->appendChild($item);
    }

    echo $xml->saveXML();

} catch (PDOException $e) {
    // Логирование ошибки
    error_log("Database Error: " . $e->getMessage());
    
    // Вывод ошибки в XML формате
    $errorXml = new DOMDocument('1.0', 'UTF-8');
    $error = $errorXml->createElement('error', htmlspecialchars($e->getMessage()));
    $errorXml->appendChild($error);
    echo $errorXml->saveXML();
    exit(1);
}