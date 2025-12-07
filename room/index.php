<?php
require_once __DIR__ . '/../dbconnect.php';

session_start(); // セッションを開始

$error = ""; // エラーメッセージ用

$_SESSION["room_id"] = filter_input(INPUT_GET,'room_id');
$room_id = $_SESSION["room_id"];

// 入室ボタンが押された場合
if (isset($_POST['action']) && $_POST['action'] === 'enter') {
    $name = trim($_POST['hdn']); // 前後の空白削除（全角空白対応は後述）

    // 全角・半角空白をすべて除去して空文字チェック
    $name_no_space = preg_replace('/[\s　]+/u', '', $name);
    
    if ($name_no_space === "") $error = "名前を入力してください。";

    if($error === "") {
        // OKなら入室
        $_SESSION['hdn'] = $name;
        $_SESSION['color'] = $_POST['color'];
        $_SESSION['entered'] = true;
        header("Location: ./?room_id=$room_id"); // POSTのリロード対策
        exit();
    }
}

// 退室ボタンが押された場合
if (isset($_POST['action']) && $_POST['action'] === 'exit') {
    unset($_SESSION['hdn']);

    unset($_SESSION['entered']); // 入室状態を削除
    header("Location: ./?room_id=$room_id");
    exit();
}

// 入室状態の確認
$entered = isset($_SESSION['entered']) && $_SESSION['entered'] === true;

$hdn = $_SESSION['hdn'] ?? NULL;
$color = $_SESSION['color'] ?? "#F5DEB3";

unset($_SESSION["room_id"]);


// 部屋名が存在しない場合
$pdo = connect();
$stmt = $pdo->query("SHOW TABLES");
// 数値添字だけで取得
$tables = $stmt->fetchAll(PDO::FETCH_NUM);
$chatTables = [];
foreach ($tables as $table) {
    $tableName = $table[0]; // テーブル名だけ取れる
    if (strpos($tableName, "chat") === 0) {
        $chatTables[] = $tableName;
    }
}
// $chatTables = ['chat1', 'chat2', 'chat3'];
if (!in_array('chat' . $room_id, $chatTables)) exit;
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://use.fontawesome.com/releases/v6.1.1/css/all.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="../inyou.ico">
    <title><?= 'chat' . $room_id ?></title>
</head>
<body>
<div class="container">
    <header>
        <div class="nav_div">
            <?php if (!$entered): ?>
                <a href="../">
                    <!-- <i class="fa-solid fa-backward"></i> -->
                    back
                </a>
                <h1><?= 'chat' . $room_id ?></h1>
            <?php endif ?>
            <nav>
                <?php if ($entered): ?>
                    <span style="color:mediumspringgreen"><?= 'chat' . $room_id ?></span>
                <?php endif ?>
                <span>rom : <span class="rom"></span></span>
                <span>参加者 : <span class="participants"></span></span>
                <input class="room_id" type="hidden" name="room_id" value="<?= $room_id ?>">
            </nav>
        </div>
    
        <?php if (!$entered): ?>
            <!-- 入室前 -->
            <form class="enter_form" action="./?room_id=<?= $room_id ?>" method="post">
                <input class="hdn" type="text" name="hdn" placeholder="name" value="<?= htmlspecialchars($hdn, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="enter">
                <input class="colorPicker" type="color" name="color" value="<?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?>">
                <button class="enter_btn" type="submit">入室</button>
            </form>
            <?php if ($error): ?>
                <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <div class="user_names"></div>
        <?php else: ?>
            <!-- 入室後 -->
            <form class="exit_form" action="./?room_id=<?= $room_id ?>" method="post"><!-- 退室処理 -->
                <input type="hidden" name="action" value="exit">
                <button class="exit_btn" type="submit">退室</button>
            </form>
            <!-- insert-->
            <form class="send_form">
                <!-- e.preventDefault() -->
                <div class="mes_btn_div">
                    <input class="in_hdn" type="hidden" value="<?= htmlspecialchars($hdn, ENT_QUOTES, 'UTF-8') ?>">
                    <input class="in_color" type="hidden" value="<?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?>">
                    <input class="mes" type="text" name="mes">
                    <button class="send_btn"><i class="fa-regular fa-paper-plane"></i></button>
                </div>
            </form>

            <div class="user_names"></div>
        <?php endif; ?>
    </header>
    <main></main>
</div>
<script src="main.js"></script>
</body>
</html>