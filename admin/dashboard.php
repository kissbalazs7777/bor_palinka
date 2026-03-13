<?php
require_once 'config.php';
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$table = $_GET['table'] ?? '';
$tables = ['competitions','categories','wine_colors','wine_types','grape_varieties',
           'grape_color','vintages','alcohol_categories','palinka_main_types','palinka_sub_types',
           'palinka_fruits','palinka_alcohol_categories','entries'];  // Újak hozzáadva
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        <style>
        body {font-family:Arial;padding:20px;background:#f9f9f9;}
        table {border-collapse:collapse;width:100%;margin:20px 0;}
        th, td {border:1px solid #ccc;padding:8px;text-align:left;}
        th {background:#4CAF50;color:white;}
        .btn {padding:6px 12px;margin:2px;background:#4CAF50;color:white;text-decoration:none;border-radius:4px;}
        .btn-danger {background:#f44336;}
        .btn-archive {background:#ff9800;}
        .btn-activate {background:#2196f3;}
        .container {max-width:1100px;margin:auto;}
        /* Modal stílusok */
.modal {
    display: none;
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.4);
}
.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 600px;
    border-radius: 5px;
    position: relative;
}
.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}
.close:hover {
    color: black;
}
    </style>
</head>
<body>
<div class="container">
    <h2>Admin felület – Borverseny</h2>
    <p><a href="logout.php" style="color:red;">Kilépés</a></p>

    <form method="get">
        Tábla választása: 
        <select name="table" onchange="this.form.submit()">
            <option value="">Válassz táblát...</option>
            <?php foreach($tables as $t): ?>
                <option value="<?= $t ?>" <?= $table==$t?'selected':'' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if($table): 
        require_once 'crud.php';
    endif; ?>
</div>
</body>
</html>