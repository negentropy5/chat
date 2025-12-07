<?php
require_once __DIR__ . "/dbconnect.php";

function h($str) {
    return htmlspecialchars($str,ENT_QUOTES,'UTF-8');
}

$pdo = connect();

function chat(PDO $pdo, $online_users) {
    $time = time();
    $stmt = $pdo->prepare("SELECT hdn, color FROM $online_users WHERE last_seen > ?");
    $stmt->execute([$time - 10]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $res = array_filter($items, function($n) {
        return $n['hdn'] == null;
    });
    $roms = count($res) ? count($res) : "";// rom数
    $names = array_filter($items, function($n) {
        return $n['hdn'] != null;
    });

    // 🔧 添字を振り直す
    // PHP の array_filter() 関数は、
    // 配列の要素をフィルタリングして「条件に合う要素だけ」を残しますが、
    // 元のキー（インデックス）をそのまま維持する仕様になっています。
    // array_values($array) は、
    // 配列のキーを 0 から始まる連番に振り直す関数です。
    $names = array_values($names);

    return  ["names" => $names, 'roms' => $roms, 'enters' => count($names)];
}

$onlineTables = [];

$stmt = $pdo->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_NUM);

foreach ($tables as $table) {
    $tableName = $table[0]; // 値だけ取れる
    if (strpos($tableName, "online_users") === 0) {
        $onlineTables[] = chat($pdo, $tableName);
    }
}

// 非同期通信(JS用)
if(h(filter_input(INPUT_GET,'act'))) {
    header('Content-Type: application/json');
    echo json_encode($onlineTables);
    exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="青豆Chatは小さなチャットサイトです" />
    <meta name="keywords" content="青豆Chat, 青豆チャット," />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="inyou.ico">
    <link rel="stylesheet" href="style.css">
    <title>青豆Chat</title>
</head>
<body>
<div class="container">
    <h1>青豆-Chat</h1>
    <main>
<?php foreach($onlineTables  as $key => $table): ?>
        <section>
            <a href="room/?room_id=<?= $key + 1 ?>">chat<?= $key + 1 ?></a>
<?php foreach($table['names'] as $res): ?>
            <div class="names" style="color:<?= htmlspecialchars($res['color'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($res['hdn'], ENT_QUOTES, 'UTF-8') ?>
            </div>
<?php endforeach ?>
            <div class="roms">( <?= $table["enters"]  ? $table["enters"]  : 0 ?> / 5 ) rom: <?= $table["roms"] ? $table["roms"] : 0 ?></div>
        </section>
<?php endforeach ?>
    </main>
</div>
<script src="main.js"></script>
</body>
</html>