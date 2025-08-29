<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');
//Robert Jilke, XX00-PR3-SU1-250630, 29.08.2025
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Nur POST-Requests erlaubt'
    ]);
    exit;
}

try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // JSON-Input lesen
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception("Ungültige JSON-Daten erhalten");
    }
    
    // Eingabedaten validieren und bereinigen
    $id = isset($input['id']) ? trim($input['id']) : '';
    $bez = isset($input['bez']) ? trim($input['bez']) : '';
    $beschr = isset($input['beschr']) ? trim($input['beschr']) : '';
    $preis = isset($input['preis']) ? (float)$input['preis'] : 0;
    $tierart = isset($input['tierart']) ? (int)$input['tierart'] : 0;
    
    // Validierung
    $errors = [];
    
    if (empty($id)) {
        $errors[] = "Produkt-ID ist erforderlich";
    } elseif (strlen($id) > 30) {
        $errors[] = "Produkt-ID darf maximal 30 Zeichen lang sein";
    } elseif (!preg_match('/^[A-Z0-9]+$/', $id)) {
        $errors[] = "Produkt-ID darf nur Großbuchstaben und Zahlen enthalten";
    }
    
    if (empty($bez)) {
        $errors[] = "Produktbezeichnung ist erforderlich";
    } elseif (strlen($bez) > 255) {
        $errors[] = "Produktbezeichnung darf maximal 255 Zeichen lang sein";
    }
    
    if (strlen($beschr) > 255) {
        $errors[] = "Beschreibung darf maximal 255 Zeichen lang sein";
    }
    
    if ($preis <= 0) {
        $errors[] = "Preis muss größer als 0 sein";
    } elseif ($preis > 9999999.99) {
        $errors[] = "Preis ist zu hoch";
    }
    
    if (!in_array($tierart, [1, 2])) {
        $errors[] = "Tierart muss 1 (Hund) oder 2 (Katze) sein";
    }
    
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'error' => 'Validierungsfehler: ' . implode(', ', $errors)
        ]);
        exit;
    }
    
    // Prüfen ob ID bereits existiert
    $checkQuery = "SELECT COUNT(*) as count FROM Produkt WHERE id = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$id]);
    $existsResult = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existsResult['count'] > 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Produkt-ID "' . $id . '" ist bereits vorhanden'
        ]);
        exit;
    }
    
    // Neues Produkt einfügen
    $insertQuery = "INSERT INTO Produkt (id, bez, beschr, preis, tierart) VALUES (?, ?, ?, ?, ?)";
    $insertStmt = $db->prepare($insertQuery);
    $result = $insertStmt->execute([$id, $bez, $beschr, $preis, $tierart]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Produkt erfolgreich hinzugefügt',
            'data' => [
                'id' => $id,
                'bez' => $bez,
                'beschr' => $beschr,
                'preis' => $preis,
                'tierart' => $tierart
            ]
        ]);
    } else {
        throw new Exception("Fehler beim Speichern in der Datenbank");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
