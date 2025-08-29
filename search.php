<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');
//Robert Jilke, XX00-PR3-SU1-250630, 29.08.2025
try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Parameter auslesen
    $tierart = isset($_GET['tierart']) && $_GET['tierart'] !== '' ? (int)$_GET['tierart'] : null;
    $sortOrder = isset($_GET['sort']) ? $_GET['sort'] : 'bez';
    $sortDir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'desc' ? 'DESC' : 'ASC';
    
    // Erlaubte Sortierfelder
    $allowedSorts = ['bez', 'preis', 'tierart', 'id'];
    if (!in_array($sortOrder, $allowedSorts)) {
        $sortOrder = 'bez';
    }
    
    // SQL Query aufbauen
    $sql = "SELECT id, bez, beschr, preis, tierart FROM Produkt";
    $params = [];
    
    if ($tierart !== null && in_array($tierart, [1, 2])) {
        $sql .= " WHERE tierart = ?";
        $params[] = $tierart;
    }
    
    $sql .= " ORDER BY " . $sortOrder . " " . $sortDir;
    
    // Query ausführen
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Datentypen korrigieren
    foreach ($products as &$product) {
        $product['preis'] = (float)$product['preis'];
        $product['tierart'] = (int)$product['tierart'];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $products,
        'count' => count($products),
        'filter' => $tierart ? ($tierart == 1 ? 'Hunde' : 'Katzen') : 'Alle'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'data' => [],
        'count' => 0
    ]);
}
?>