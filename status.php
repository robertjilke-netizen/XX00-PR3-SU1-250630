<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
//Robert Jilke, XX00-PR3-SU1-250630, 29.08.2025
try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Gesamtanzahl Produkte
    $totalQuery = "SELECT COUNT(*) as total FROM Produkt";
    $totalStmt = $db->prepare($totalQuery);
    $totalStmt->execute();
    $total = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Anzahl pro Tierart
    $typeQuery = "SELECT tierart, COUNT(*) as count FROM Produkt GROUP BY tierart";
    $typeStmt = $db->prepare($typeQuery);
    $typeStmt->execute();
    $byType = $typeStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Preisstatistiken
    $priceQuery = "SELECT 
                     MIN(preis) as min_price, 
                     MAX(preis) as max_price, 
                     AVG(preis) as avg_price 
                   FROM Produkt";
    $priceStmt = $db->prepare($priceQuery);
    $priceStmt->execute();
    $priceStats = $priceStmt->fetch(PDO::FETCH_ASSOC);
    
    $stats = [
        'total_products' => (int)$total,
        'dogs' => 0,
        'cats' => 0,
        'min_price' => (float)$priceStats['min_price'],
        'max_price' => (float)$priceStats['max_price'],
        'avg_price' => round((float)$priceStats['avg_price'], 2)
    ];
    
    foreach ($byType as $type) {
        if ($type['tierart'] == 1) {
            $stats['dogs'] = (int)$type['count'];
        } elseif ($type['tierart'] == 2) {
            $stats['cats'] = (int)$type['count'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>