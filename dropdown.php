<?php
/**
 * Universal Dropdown Generator - FIXED for competitions_db + FILTER támogatása
 */
header('Content-Type: application/json; charset=utf-8');
$action = $_GET['action'] ?? '';
if ($action === 'get_options') {
    $table      = $_GET['table'] ?? '';
    $valueField = $_GET['value'] ?? 'id';
    $textField  = $_GET['text'] ?? 'name';
    $orderBy    = $_GET['order'] ?? 'name';
    $filter     = $_GET['filter'] ?? '';           // pl. "sub_type_id IS NULL AND is_wild = 1"
    $whereField = $_GET['where'] ?? '';
    $whereValue = $_GET['where_value'] ?? '';

    $host = 'localhost';
    $db   = 'competitions_db';
    $user = 'root';
    $pass = '';

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $params = [];

        if ($table === 'grape_varieties' && $whereField === 'wine_color_id') {
            $sql = "SELECT g.id as value, g.name as text
                    FROM grape_varieties g
                    JOIN grape_color gc ON g.id = gc.grape_id
                    WHERE gc.wine_color_id = ?
                    ORDER BY g.name";
            $params = [$whereValue];
        }
        elseif ($table === 'vintages') {
            $sql = "SELECT id as value, year as text FROM vintages ORDER BY year DESC";
        }
        else {
            $sql = "SELECT `$valueField` as value, `$textField` as text FROM `$table`";

            $whereAdded = false;

            // WHERE feltétel (egyszerű egyenlőség)
            if ($whereField && $whereValue !== '') {
                $sql .= " WHERE `$whereField` = ?";
                $params[] = $whereValue;
                $whereAdded = true;
            }

            // FILTER támogatása (bonyolultabb feltétel, pl. IS NULL, AND stb.)
            if ($filter !== '') {
                if ($whereAdded) {
                    $sql .= " AND (" . $filter . ")";
                } else {
                    $sql .= " WHERE " . $filter;
                }
                // NINCS paraméter, mert a filter már tartalmazza a teljes kifejezést (IS NULL, = 1 stb.)
            }

            $sql .= " ORDER BY `$orderBy`";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}
echo json_encode(['error' => 'Unknown action']);