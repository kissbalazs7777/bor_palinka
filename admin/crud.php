<?php
// ==================== Kapcsolatok definíciója ====================
$relationships = [
    'wine_colors' => [
        'category_id' => ['table' => 'categories', 'display_field' => 'name']
    ],
    'grape_color' => [
        'grape_id' => ['table' => 'grape_varieties', 'display_field' => 'name'],
        'wine_color_id' => ['table' => 'wine_colors', 'display_field' => 'name']
    ],
    'palinka_sub_types' => [
        'main_type_id' => ['table' => 'palinka_main_types', 'display_field' => 'name']
    ],
    'palinka_fruits' => [
        'sub_type_id' => ['table' => 'palinka_sub_types', 'display_field' => 'name']
    ],
    'entries' => [
        'competition_id' => ['table' => 'competitions', 'display_field' => 'name'],
        'category_id' => ['table' => 'categories', 'display_field' => 'name'],
        'wine_color_id' => ['table' => 'wine_colors', 'display_field' => 'name'],
        'wine_type_id' => ['table' => 'wine_types', 'display_field' => 'name'],
        'vintage_id' => ['table' => 'vintages', 'display_field' => 'year'],
        'alcohol_category_id' => ['table' => 'alcohol_categories', 'display_field' => 'name'],
        'palinka_main_type_id' => ['table' => 'palinka_main_types', 'display_field' => 'name'],
        'palinka_sub_type_id' => ['table' => 'palinka_sub_types', 'display_field' => 'name'],
        'palinka_alcohol_category_id' => ['table' => 'palinka_alcohol_categories', 'display_field' => 'name'],
        'grapes' => ['table' => 'grape_varieties', 'display_field' => 'name']
    ],
    'entry_grapes' => [
        'grape_id' => ['table' => 'grape_varieties', 'display_field' => 'name']
    ]
];

// ==================== Magyar címkék ====================
$fieldLabels = [
    'competition_id' => 'Verseny',
    'category_id' => 'Főkategória',
    'wine_color_id' => 'Bor színe',
    'wine_type_id' => 'Bor típusa',
    'vintage_id' => 'Évjárat',
    'aged_in_barrel' => 'Hordóban érlelt',
    'barrel_months' => 'Hordós hónapok száma',
    'alcohol_category_id' => 'Alkohol kategória (bor)',
    'palinka_main_type_id' => 'Pálinka fő típus',
    'palinka_sub_type_id' => 'Pálinka altípus',
    'palinka_alcohol_category_id' => 'Alkohol kategória (pálinka)',
    'first_name' => 'Keresztnév',
    'last_name' => 'Vezetéknév',
    'middle_name' => 'Középső név',
    'email' => 'E-mail cím',
    'phone' => 'Telefonszám',
    'notes' => 'Megjegyzések',
    'created_at' => 'Létrehozva',
    'grapes' => 'Szőlőfajták',
    'fruits' => 'Gyümölcsök',
    'entry_number' => 'Nevezési sorszám'
];

// Dió ID lekérdezése
$dioId = $pdo->query("SELECT id FROM palinka_fruits WHERE name = 'Dió'")->fetchColumn() ?: 0;

// ==================== CRUD – barrel_months NULL logika + pálinka logika ====================
if ($_POST && isset($_POST['add'])) {
    try {
        $pdo->beginTransaction();
        $fields = [];
        $values = [];
        foreach ($_POST as $k => $v) {
            if ($k === 'add' || $k === 'grapes' || $k === 'fruits') continue;
            if ($k === 'barrel_months' && (!isset($_POST['aged_in_barrel']) || $_POST['aged_in_barrel'] == 0)) {
                $v = null;
            }
            $fields[] = $k;
            $values[] = $v;
        }
        // Pálinka/Bor logika: NULL irreleváns mezők
        $catId = (int)($_POST['category_id'] ?? 0);
        $catName = $pdo->query("SELECT name FROM categories WHERE id = $catId")->fetchColumn();
        $isPalinka = stripos($catName, 'pálinka') !== false;
        if ($isPalinka) {
            // NULL bor mezők
            $_POST['wine_color_id'] = null;
            $_POST['wine_type_id'] = null;
            $_POST['aged_in_barrel'] = 0;
            $_POST['barrel_months'] = null;
            $_POST['alcohol_category_id'] = null;
            // Dió special
            $mainTypeId = (int)($_POST['palinka_main_type_id'] ?? 0);
            $mainName = $pdo->query("SELECT name FROM palinka_main_types WHERE id = $mainTypeId")->fetchColumn();
            if ($mainName === 'Dió' && !isset($_POST['fruits'])) {
                $_POST['fruits'] = [$dioId];
            }
        } else {
            // NULL pálinka mezők
            $_POST['palinka_main_type_id'] = null;
            $_POST['palinka_sub_type_id'] = null;
            $_POST['palinka_alcohol_category_id'] = null;
            unset($_POST['fruits']);
        }
        // Mezők hozzáadása (újra, mert módosultak)
        foreach (['wine_color_id', 'wine_type_id', 'aged_in_barrel', 'barrel_months', 'alcohol_category_id', 
                  'palinka_main_type_id', 'palinka_sub_type_id', 'palinka_alcohol_category_id'] as $extraK) {
            if (!in_array($extraK, $fields)) {
                $fields[] = $extraK;
                $values[] = $_POST[$extraK] ?? null;
            }
        }
        $sql = "INSERT INTO `$table` (" . implode(',', $fields) . ") VALUES (" . str_repeat('?,', count($fields)-1) . "?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $newId = $pdo->lastInsertId();

        if ($table === 'entries') {
            if (isset($_POST['grapes'])) {
                $grapeStmt = $pdo->prepare("INSERT INTO entry_grapes (entry_id, grape_id) VALUES (?, ?)");
                foreach ((array)$_POST['grapes'] as $grapeId) {
                    $grapeStmt->execute([$newId, $grapeId]);
                }
            }
            if (isset($_POST['fruits'])) {
                $fruitStmt = $pdo->prepare("INSERT INTO entry_palinka_fruits (entry_id, fruit_id) VALUES (?, ?)");
                foreach ((array)$_POST['fruits'] as $fruitId) {
                    $fruitStmt->execute([$newId, $fruitId]);
                }
            }
        }
        $pdo->commit();
        echo "<p style='color:green'>Új rekord sikeresen hozzáadva!</p>";
        echo "<script>setTimeout(() => { window.location = '?table=$table'; }, 1500);</script>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Hiba: " . $e->getMessage() . "</p>";
    }
}

if ($_POST && isset($_POST['update'])) {
    try {
        $id = (int)$_POST['id'];
        $pdo->beginTransaction();
        $set = [];
        $values = [];
        foreach ($_POST as $k => $v) {
            if ($k === 'update' || $k === 'id' || $k === 'grapes' || $k === 'fruits') continue;
            if ($k === 'barrel_months' && (!isset($_POST['aged_in_barrel']) || $_POST['aged_in_barrel'] == 0)) {
                $v = null;
            }
            $set[] = "$k = ?";
            $values[] = $v;
        }
        // Pálinka/Bor logika: NULL irreleváns
        $catId = (int)($_POST['category_id'] ?? 0);
        $catName = $pdo->query("SELECT name FROM categories WHERE id = $catId")->fetchColumn();
        $isPalinka = stripos($catName, 'pálinka') !== false;
        if ($isPalinka) {
            $_POST['wine_color_id'] = null;
            $_POST['wine_type_id'] = null;
            $_POST['aged_in_barrel'] = 0;
            $_POST['barrel_months'] = null;
            $_POST['alcohol_category_id'] = null;
            $mainTypeId = (int)($_POST['palinka_main_type_id'] ?? 0);
            $mainName = $pdo->query("SELECT name FROM palinka_main_types WHERE id = $mainTypeId")->fetchColumn();
            if ($mainName === 'Dió' && !isset($_POST['fruits'])) {
                $_POST['fruits'] = [$dioId];
            }
        } else {
            $_POST['palinka_main_type_id'] = null;
            $_POST['palinka_sub_type_id'] = null;
            $_POST['palinka_alcohol_category_id'] = null;
            unset($_POST['fruits']);
        }
        // Extra set hozzáadása
        foreach (['wine_color_id', 'wine_type_id', 'aged_in_barrel', 'barrel_months', 'alcohol_category_id', 
                  'palinka_main_type_id', 'palinka_sub_type_id', 'palinka_alcohol_category_id'] as $extraK) {
            if (!in_array("$extraK = ?", $set)) {
                $set[] = "$extraK = ?";
                $values[] = $_POST[$extraK] ?? null;
            }
        }
        $values[] = $id;
        $sql = "UPDATE `$table` SET " . implode(', ', $set) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);

        if ($table === 'entries') {
            $pdo->prepare("DELETE FROM entry_grapes WHERE entry_id = ?")->execute([$id]);
            if (isset($_POST['grapes'])) {
                $grapeStmt = $pdo->prepare("INSERT INTO entry_grapes (entry_id, grape_id) VALUES (?, ?)");
                foreach ((array)$_POST['grapes'] as $grapeId) {
                    $grapeStmt->execute([$id, $grapeId]);
                }
            }
            $pdo->prepare("DELETE FROM entry_palinka_fruits WHERE entry_id = ?")->execute([$id]);
            if (isset($_POST['fruits'])) {
                $fruitStmt = $pdo->prepare("INSERT INTO entry_palinka_fruits (entry_id, fruit_id) VALUES (?, ?)");
                foreach ((array)$_POST['fruits'] as $fruitId) {
                    $fruitStmt->execute([$id, $fruitId]);
                }
            }
        }
        $pdo->commit();
        echo "<p style='color:green'>Rekord sikeresen szerkesztve!</p>";
        echo "<script>setTimeout(() => { window.location = '?table=$table'; }, 1500);</script>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Hiba: " . $e->getMessage() . "</p>";
    }
}

if (isset($_GET['delete'])) {
    try {
        $id = (int)$_GET['delete'];
        $pdo->beginTransaction();
        if ($table === 'entries') {
            $pdo->prepare("DELETE FROM entry_grapes WHERE entry_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM entry_palinka_fruits WHERE entry_id = ?")->execute([$id]);
        }
        $stmt = $pdo->prepare("DELETE FROM `$table` WHERE id = ?");
        $stmt->execute([$id]);
        $pdo->commit();
        echo "<p style='color:red'>Rekord törölve!</p>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red'>Hiba: " . $e->getMessage() . "</p>";
    }
}

// Archiválás/aktiválás (változatlan)

// ==================== LISTÁZÁS ====================
$cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);

$select = [];
$joins = [];
$displayFields = $relationships[$table] ?? [];
foreach ($cols as $col) {
    $field = $col['Field'];
    if (isset($displayFields[$field])) {
        $rel = $displayFields[$field];
        $alias = $field . '_display';
        $select[] = "$table.$field AS $field, {$rel['table']}.{$rel['display_field']} AS $alias";
        $joins[] = "LEFT JOIN {$rel['table']} ON {$rel['table']}.id = $table.$field";
    } else {
        $select[] = "$table.$field";
    }
}
$selectSql = implode(', ', $select);
$joinSql = implode(' ', $joins);
if ($table === 'entries') {
    $selectSql .= ", gr.grapes_display, pf.fruits_display";
    $sql = "SELECT $selectSql FROM `$table` $joinSql 
            LEFT JOIN (SELECT entry_id, GROUP_CONCAT(g.name SEPARATOR ', ') AS grapes_display 
                       FROM entry_grapes eg JOIN grape_varieties g ON eg.grape_id = g.id GROUP BY entry_id) AS gr ON gr.entry_id = entries.id
            LEFT JOIN (SELECT entry_id, GROUP_CONCAT(f.name SEPARATOR ', ') AS fruits_display 
                       FROM entry_palinka_fruits epf JOIN palinka_fruits f ON epf.fruit_id = f.id GROUP BY entry_id) AS pf ON pf.entry_id = entries.id";
} else {
    $sql = "SELECT $selectSql FROM `$table` $joinSql";
}
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>" . strtoupper($table) . " tábla</h3>";
echo "<table><tr>";
foreach($cols as $col) {
    $f = $col['Field'];
    $header = isset($fieldLabels[$f]) ? $fieldLabels[$f] : $f;
    echo "<th>" . $header . "</th>";
}
if ($table === 'entries') echo "<th>" . ($fieldLabels['grapes'] ?? 'Szőlőfajták') . "</th><th>" . ($fieldLabels['fruits'] ?? 'Gyümölcsök') . "</th>";
echo "<th>Művelet</th></tr>";

foreach($rows as $row) {
    echo "<tr>";
    foreach($cols as $col) {
        $field = $col['Field'];
        $display = isset($displayFields[$field]) ? $row[$field . '_display'] ?? '' : htmlspecialchars($row[$field] ?? '');
        echo "<td>" . $display . "</td>";
    }
    if ($table === 'entries') echo "<td>" . htmlspecialchars($row['grapes_display'] ?? '') . "</td><td>" . htmlspecialchars($row['fruits_display'] ?? '') . "</td>";
    echo "<td>";
    echo "<a href='?table=$table&edit=" . $row['id'] . "' class='btn'>Szerkesztés</a> ";
    echo "<a href='?table=$table&delete=" . $row['id'] . "' class='btn btn-danger' onclick=\"return confirm('Biztos törlöd?')\">Törlés</a>";
    if ($table === 'competitions') {
        if ($row['obsolete'] == 1) {
            echo " <a href='?table=$table&activate=" . $row['id'] . "' class='btn btn-activate'>Aktiválás</a>";
        } else {
            echo " <a href='?table=$table&archive=" . $row['id'] . "' class='btn btn-archive'>Archiválás</a>";
        }
    }
    echo "</td></tr>";
}
echo "</table>";

// ==================== MODAL + ŰRLAP – required logika ====================
$isEdit = isset($_GET['edit']);
$editId = $isEdit ? (int)$_GET['edit'] : 0;
$editData = $isEdit ? $pdo->query("SELECT * FROM `$table` WHERE id = $editId")->fetch(PDO::FETCH_ASSOC) : [];
$editGrapes = ($isEdit && $table === 'entries') ? $pdo->query("SELECT grape_id FROM entry_grapes WHERE entry_id = $editId")->fetchAll(PDO::FETCH_COLUMN) : [];
$editFruits = ($isEdit && $table === 'entries') ? $pdo->query("SELECT fruit_id FROM entry_palinka_fruits WHERE entry_id = $editId")->fetchAll(PDO::FETCH_COLUMN) : [];

echo "<br><a href='?table=" . htmlspecialchars($table) . "&new=1' class='btn'>Új rekord hozzáadása</a><br><br>";

// Modal CSS (változatlan)

// Modal tartalom
echo '<div id="crudModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h4 id="modalTitle">' . ($isEdit ? 'Rekord szerkesztése' : 'Új rekord hozzáadása') . '</h4>
        <form method="post">';

if ($isEdit) echo "<input type='hidden' name='id' value='$editId'>";

foreach($cols as $col) {
    $f = $col['Field'];
    if ($f === 'id' || $f === 'created_at' || ($table === 'competitions' && $f === 'obsolete' && !$isEdit)) continue;

    $value = $editData[$f] ?? '';
    $labelText = isset($fieldLabels[$f]) ? $fieldLabels[$f] : $f;

    $required = 'required';
    if ($table === 'entries') {
        if ($f === 'middle_name') $required = '';
        if ($f === 'barrel_months') {
            $aged = $editData['aged_in_barrel'] ?? ($_POST['aged_in_barrel'] ?? 0);
            if ($aged == 0) $required = '';
        }
    }

    if (isset($displayFields[$f])) {
        $rel = $displayFields[$f];
        $options = $pdo->query("SELECT id, {$rel['display_field']} FROM {$rel['table']} ORDER BY {$rel['display_field']}")->fetchAll(PDO::FETCH_KEY_PAIR);
        echo "<label for='$f'>$labelText:</label><select name='$f' id='$f' $required>";
        echo "<option value=''>Válassz...</option>";
        foreach ($options as $oid => $oname) {
            $sel = $value == $oid ? 'selected' : '';
            echo "<option value='$oid' $sel>$oname</option>";
        }
        echo "</select><br><br>";
    } else {
        $type = strpos($col['Type'], 'int') !== false ? 'number' : 'text';
        if ($col['Type'] === 'text') $type = 'textarea';
        echo "<label for='$f'>$labelText:</label>";
        if ($type === 'textarea') {
            echo "<textarea name='$f' id='$f'>$value</textarea>";
        } else {
            echo "<input type='$type' name='$f' id='$f' value='$value' $required>";
        }
        echo "<br><br>";
    }
}

if ($table === 'entries') {
    // Grape select (hidden initially)
    $grapeOptions = $pdo->query("SELECT id, name FROM grape_varieties ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
    echo "<label for='grapes' style='display:none;'>Szőlőfajták:</label><select name='grapes[]' id='grapes' multiple style='display:none; height:180px;'>";
    foreach ($grapeOptions as $gid => $gname) {
        $sel = in_array($gid, $editGrapes) ? 'selected' : '';
        echo "<option value='$gid' $sel>$gname</option>";
    }
    echo "</select><br><br>";

    // Fruits select (hidden initially)
    echo "<label for='fruits' style='display:none;'>Gyümölcsök:</label><select name='fruits[]' id='fruits' style='display:none; height:180px;'>";
    // Options JS-ben töltve
    echo "</select><br><br>";
}

$btnText = $isEdit ? 'update' : 'add';
$btnLabel = $isEdit ? 'Mentés (szerkesztés)' : 'Rekord hozzáadása';
echo "<button type='submit' name='$btnText' class='btn'>$btnLabel</button></form>
    </div>
</div>";

// Adatok JS-hez (palinka dinamika)
$mainTypes = $pdo->query("SELECT id, name FROM palinka_main_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$subTypes = $pdo->query("SELECT id, name, main_type_id FROM palinka_sub_types ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$fruits = $pdo->query("SELECT id, name, sub_type_id, is_wild FROM palinka_fruits ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Modal JS
echo '<script>
function closeModal() {
    document.getElementById("crudModal").style.display = "none";
}

const mainTypes = ' . json_encode($mainTypes) . ';
const subTypes = ' . json_encode($subTypes) . ';
const fruitsData = ' . json_encode($fruits) . ';
const dioId = ' . $dioId . ';

document.addEventListener("DOMContentLoaded", () => {
    const categorySelect = document.querySelector("select[name=\"category_id\"]");
    const vintageSelect = document.querySelector("select[name=\"vintage_id\"]");
    const alcoholBor = document.querySelector("select[name=\"alcohol_category_id\"]");
    const alcoholPal = document.querySelector("select[name=\"palinka_alcohol_category_id\"]") || null; // Ha nincs, null
    const mainTypeSelect = document.querySelector("select[name=\"palinka_main_type_id\"]");
    const subTypeSelect = document.querySelector("select[name=\"palinka_sub_type_id\"]");
    const grapesSelect = document.getElementById("grapes");
    const fruitsSelect = document.getElementById("fruits");
    const grapesLabel = grapesSelect.previousElementSibling;
    const fruitsLabel = fruitsSelect.previousElementSibling;

    function toggleFields() {
        const catVal = categorySelect.value;
        const catText = categorySelect.options[categorySelect.selectedIndex]?.text.trim() || "";
        const isPalinka = catText.toLowerCase().includes("pálinka");

        // Bor mezők
        const borFields = ["wine_color_id", "wine_type_id", "aged_in_barrel", "barrel_months", "alcohol_category_id"];
        borFields.forEach(f => {
            const el = document.querySelector(`[name="${f}"]`);
            if (el) {
                const label = el.previousElementSibling;
                label.style.display = isPalinka ? "none" : "";
                el.style.display = isPalinka ? "none" : "";
                if (isPalinka) el.removeAttribute("required");
                else el.setAttribute("required", "required");
            }
        });

        // Pálinka mezők
        const palFields = ["palinka_main_type_id", "palinka_sub_type_id", "palinka_alcohol_category_id"];
        palFields.forEach(f => {
            const el = document.querySelector(`[name="${f}"]`);
            if (el) {
                const label = el.previousElementSibling;
                label.style.display = isPalinka ? "" : "none";
                el.style.display = isPalinka ? "" : "none";
                if (isPalinka) el.setAttribute("required", "required");
                else el.removeAttribute("required");
            }
        });

        // Vintage mindkettőnél
        vintageSelect.previousElementSibling.style.display = "";
        vintageSelect.style.display = "";
        vintageSelect.setAttribute("required", "required");

        // Grapes és Fruits
        grapesLabel.style.display = "none";
        grapesSelect.style.display = "none";
        fruitsLabel.style.display = "none";
        fruitsSelect.style.display = "none";

        if (isPalinka) {
            togglePalinkaFields();
        }
    }

    function togglePalinkaFields() {
        const mainVal = mainTypeSelect.value;
        const mainText = mainTypeSelect.options[mainTypeSelect.selectedIndex]?.text.trim() || "";

        // Sub type show/hide
        const subLabel = subTypeSelect.previousElementSibling;
        subLabel.style.display = (mainText === "Termesztett gyümölcs" || mainText === "Borpárlat") ? "" : "none";
        subTypeSelect.style.display = (mainText === "Termesztett gyümölcs" || mainText === "Borpárlat") ? "" : "none";
        if (subLabel.style.display === "none") subTypeSelect.removeAttribute("required");
        else subTypeSelect.setAttribute("required", "required");

        // Filter sub options
        subTypeSelect.innerHTML = "<option value=\"\">Válassz...</option>";
        subTypes.filter(st => st.main_type_id == mainVal).forEach(st => {
            const opt = document.createElement("option");
            opt.value = st.id;
            opt.text = st.name;
            if (st.id == "' . ($editData['palinka_sub_type_id'] ?? '') . '") opt.selected = true;
            subTypeSelect.add(opt);
        });

        // Fruits/ Grapes logika
        fruitsSelect.innerHTML = "";
        fruitsSelect.removeAttribute("multiple");
        fruitsSelect.removeAttribute("required");
        grapesSelect.style.display = "none";
        grapesLabel.style.display = "none";
        fruitsSelect.style.display = "none";
        fruitsLabel.style.display = "none";

        if (mainText === "Termesztett gyümölcs") {
            const subVal = subTypeSelect.value;
            const subText = subTypeSelect.options[subTypeSelect.selectedIndex]?.text.trim() || "";
            if (subText === "Szőlő") {
                grapesLabel.style.display = "";
                grapesSelect.style.display = "";
                grapesSelect.removeAttribute("multiple"); // single
                grapesSelect.setAttribute("required", "required");
            } else if (subText === "Csonthéjas" || subText === "Almatermésű") {
                fruitsLabel.style.display = "";
                fruitsSelect.style.display = "";
                fruitsSelect.removeAttribute("multiple"); // single
                fruitsSelect.setAttribute("required", "required");
                // Filter fruits
                fruitsData.filter(f => f.sub_type_id == subVal).forEach(f => {
                    const opt = document.createElement("option");
                    opt.value = f.id;
                    opt.text = f.name;
                    if ("' . implode(',', $editFruits) . '".split(",").includes(f.id + "")) opt.selected = true;
                    fruitsSelect.add(opt);
                });
            }
        } else if (mainText === "Vad gyümölcs") {
            fruitsLabel.style.display = "";
            fruitsSelect.style.display = "";
            fruitsSelect.removeAttribute("multiple"); // single
            fruitsSelect.setAttribute("required", "required");
            fruitsData.filter(f => f.is_wild == 1).forEach(f => {
                const opt = document.createElement("option");
                opt.value = f.id;
                opt.text = f.name;
                if ("' . implode(',', $editFruits) . '".split(",").includes(f.id + "")) opt.selected = true;
                fruitsSelect.add(opt);
            });
        } else if (mainText === "Borpárlat") {
            const subText = subTypeSelect.options[subTypeSelect.selectedIndex]?.text.trim() || "";
            if (subText === "Törköly" || subText === "Seprő") {
                // Nem kötelező, de opcionális grape single
                grapesLabel.style.display = "";
                grapesSelect.style.display = "";
                grapesSelect.removeAttribute("multiple");
                grapesSelect.removeAttribute("required");
            }
        } else if (mainText === "Dió") {
            // Hidden select dio-val
            fruitsSelect.innerHTML = `<option value="${dioId}" selected></option>`;
            fruitsSelect.setAttribute("required", "required");
        } else if (mainText === "Vegyes") {
            fruitsLabel.style.display = "";
            fruitsSelect.style.display = "";
            fruitsSelect.setAttribute("multiple", "multiple");
            fruitsSelect.setAttribute("required", "required");
            fruitsData.forEach(f => {
                const opt = document.createElement("option");
                opt.value = f.id;
                opt.text = f.name;
                if ("' . implode(',', $editFruits) . '".split(",").includes(f.id + "")) opt.selected = true;
                fruitsSelect.add(opt);
            });
        }
    }

    categorySelect.addEventListener("change", toggleFields);
    mainTypeSelect.addEventListener("change", togglePalinkaFields);
    subTypeSelect.addEventListener("change", togglePalinkaFields);
    toggleFields(); // Init
});
';
if ($isEdit || isset($_GET['new'])) {
    echo 'document.getElementById("crudModal").style.display = "block";';
}
echo '</script>';
?>