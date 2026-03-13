<?php
header('Content-Type: application/json; charset=utf-8');
$data = json_decode(file_get_contents('php://input'), true);
$host = 'localhost';
$db = 'competitions_db';
$user = 'root';
$pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Bővített INSERT – pálinka mezőkkel
    $stmt = $pdo->prepare("
        INSERT INTO entries (
            competition_id, category_id, wine_color_id, wine_type_id, vintage_id,
            aged_in_barrel, barrel_months, alcohol_category_id,
            palinka_main_type_id, palinka_sub_type_id, palinka_alcohol_category_id,
            first_name, last_name, middle_name, email, phone, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['competition_id'],
        $data['category_id'],
        $data['wine_color_id'] ?? null,
        $data['wine_type_id'] ?? null,
        $data['vintage_id'] ?? null,
        $data['aged_in_barrel'] ?? 0,
        $data['barrel_months'] ?? null,
        $data['alcohol_category_id'] ?? null,
        $data['palinka_main_type_id'] ?? null,
        $data['palinka_sub_type_id'] ?? null,
        $data['palinka_alcohol_category_id'] ?? null,
        $data['first_name'],
        $data['last_name'],
        $data['middle_name'] ?? null,
        $data['email'] ?? null,
        $data['phone'] ?? null,
        $data['notes'] ?? null
    ]);
    $entryId = $pdo->lastInsertId();

    // Szőlőfajták (bor + szőlőpálinka esetén)
    if (!empty($data['grapes']) && is_array($data['grapes'])) {
        $grapeStmt = $pdo->prepare("INSERT INTO entry_grapes (entry_id, grape_id) VALUES (?, ?)");
        foreach ($data['grapes'] as $grapeId) {
            $grapeStmt->execute([$entryId, $grapeId]);
        }
    }

    // Pálinka gyümölcsök (nem szőlőpálinka esetén)
    if (!empty($data['palinka_fruits']) && is_array($data['palinka_fruits'])) {
        $fruitStmt = $pdo->prepare("INSERT INTO entry_palinka_fruits (entry_id, fruit_id) VALUES (?, ?)");
        foreach ($data['palinka_fruits'] as $fruitId) {
            $fruitStmt->execute([$entryId, $fruitId]);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Nevezés sikeresen rögzítve!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}