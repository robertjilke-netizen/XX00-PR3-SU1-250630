<?php
require_once '../config/database.php';
//Robert Jilke, XX00-PR3-SU1-250630, 29.08.2025
try {
    // Verbindung ohne Datenbank für Erstellung
    $pdo = new PDO("mysql:host=localhost;charset=utf8", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🚀 Tierfutter Webshop - Datenbankeinrichtung</h2>";
    echo "<hr>";
    
    // Datenbank erstellen
    echo "<p>Erstelle Datenbank 'tierfutter_db'...</p>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS tierfutter_db CHARACTER SET utf8 COLLATE utf8_general_ci");
    echo "<p style='color: green;'>✅ Datenbank erstellt!</p>";
    
    // Zur neuen Datenbank verbinden
    $pdo->exec("USE tierfutter_db");
    
    // Tabelle erstellen
    echo "<p>Erstelle Tabelle 'Produkt'...</p>";
    $createTable = "
        CREATE TABLE IF NOT EXISTS Produkt (
            id VARCHAR(30) PRIMARY KEY,
            bez VARCHAR(255) NOT NULL,
            beschr VARCHAR(255),
            preis DECIMAL(10,2) NOT NULL,
            tierart INT NOT NULL CHECK (tierart IN (1, 2)),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ";
    $pdo->exec($createTable);
    echo "<p style='color: green;'>✅ Tabelle erstellt!</p>";
    
    // Beispieldaten einfügen
    echo "<p>Füge Beispielprodukte hinzu...</p>";
    $products = [
        ['HF004', 'BARF Rohfutter Mix', 'Biologisch artgerechtes rohes Futter', 19.90, 1],
        ['HF005', 'Wolfsblut Wild Duck', 'Getreidefreies Premium Hundefutter mit Ente 24x400g', 34.95, 1],
        ['KF004', 'Sheba Nassfutter Multipack', '12er Pack verschiedene Geschmacksrichtungen', 15.60, 2],
    ];
    
    $insertStmt = $pdo->prepare("
        INSERT INTO Produkt (id, bez, beschr, preis, tierart) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            bez = VALUES(bez), 
            beschr = VALUES(beschr), 
            preis = VALUES(preis), 
            tierart = VALUES(tierart)
    ");
    
    $inserted = 0;
    foreach ($products as $product) {
        $insertStmt->execute($product);
        $inserted++;
        echo "<p style='color: blue; margin-left: 20px;'>➕ {$product[1]} ({$product[0]})</p>";
    }
    
    echo "<p style='color: green;'>✅ {$inserted} Produkte eingefügt!</p>";
    echo "<hr>";
    echo "<h3 style='color: green;'>🎉 Setup erfolgreich abgeschlossen!</h3>";
    echo "<p><a href='../index.html' style='background: #4ecdc4; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 Zum Webshop</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Fehler: " . $e->getMessage() . "</p>";
}
?>

// api/status.php - Datenbankstatus prüfen
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Testabfrage
    $query = "SELECT COUNT(*) as count FROM Produkt";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Datenbankverbindung erfolgreich',
        'products_count' => (int)$result['count']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

// api/search.php - Produktsuche API
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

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