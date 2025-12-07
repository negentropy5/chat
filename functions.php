<?php
require_once __DIR__ . '/dbconnect.php';

$pdo = connect();

class ChatApp {
    private PDO $pdo;
    private string $chatTable;
    private string $onlineTable;

    public function __construct(PDO $pdo, string $chatTable = 'chat', string $onlineTable = 'online_users') {
        $this->pdo = $pdo;
        $this->chatTable = $chatTable;
        $this->onlineTable = $onlineTable;
    }

    public function h($str) { // ← クラス外からも使うなら public にしてOK
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }

    public function ajax($data): void {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    private function getIp(): string {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    public function clear(): void {
         // {}（波かっこ）は「変数を明確に囲うための記号」
        $sql = "DELETE FROM {$this->chatTable} WHERE ip = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$this->getIp()]);
    }

    public function adminClear(): void {
         // {}（波かっこ）は「変数を明確に囲うための記号」
        $sql = "DELETE FROM {$this->chatTable}";
        $this->pdo->query($sql);
    }

    public function insert(string $hdn, string $mes, string $color): bool {
        // ✅連投防止処理🔥連投チェック（同一IPで1秒以内）
        $ip = $this->getIp();
        $now = time();
        // created→ [DATETIME] "2025-12-02 14:35:20"
        // 🔥UNIX_TIMESTAMP(created)→ [INT] 1760000120
        // time()→ [INT] 1760000125
        $sql = "SELECT UNIX_TIMESTAMP(created) FROM {$this->chatTable}
                WHERE ip = ?
                ORDER BY id DESC
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$ip]);
        $last = $stmt->fetchColumn();
        if ($last !== false && ($now - $last) < 1) {
            // 1秒以内 → 投稿禁止
            return false;
        }

        $sql = "INSERT INTO {$this->chatTable} (hdn, color, mes, ip)
                VALUES (:hdn, :color, :mes, :ip)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':hdn' => $hdn,
            ':color' => $color,
            ':mes' => $mes,
            ':ip' => $this->getIp(),
        ]);
    }

    public function selectLastId() {
        $sql = "SELECT id FROM {$this->chatTable} ORDER BY id DESC LIMIT 1";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function select(string $hdn, string $color, int $act): void {
        $sql = "SELECT id, hdn, mes, color, ip, RIGHT(created, 14) AS created
                FROM {$this->chatTable}
                WHERE id > ?
                ORDER BY id DESC
                LIMIT 70";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$act]);
        $result = $stmt->fetchAll();

        $this->ajax([
            'selects' => $result,
            'user' => $this->updateOnline($hdn, $color)
        ]);
    }

    public function updateOnline(string $hdn, string $color) {
        $ip = $this->getIp();
        $time = time();

        // 🔸 値が空ならnullに変換（これが超大事！）
        $hdn = $hdn ?: null;
        $color = $color ?: null;

        // 古いデータ削除
        $this->pdo->query("DELETE FROM {$this->onlineTable} WHERE last_seen < " . ($time - 10));

        // 挿入 or 更新
        $sql = "INSERT INTO {$this->onlineTable} (ip, hdn, color, last_seen)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), hdn = VALUES(hdn), color = VALUES(color)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$ip, $hdn, $color, $time]);

        // 現在のオンライン一覧
        $result = $this->pdo->query("SELECT hdn, color FROM {$this->onlineTable}");
        return $result->fetchAll();
    }
}

$chatPost = filter_input(INPUT_POST, 'chat') ?? '';
$online_usersPost = filter_input(INPUT_POST, 'online_users') ?? '';
$chat = new ChatApp($pdo, $chatPost, $online_usersPost);

// フォームデータ取得
// $chat->h() は「ChatApp クラスの中にある h() メソッドを使う」という意味
$hdn   = $chat->h(mb_substr(filter_input(INPUT_POST, 'hdn') ?? '', 0, 15));
$mes   = $chat->h(mb_substr(filter_input(INPUT_POST, 'mes') ?? '', 0, 500));
$color = $chat->h(filter_input(INPUT_POST, 'color') ?? '');
// actを整数として取得
$act = filter_input(INPUT_POST, 'act', FILTER_VALIDATE_INT);
$act = $act ?? 0; // NULLなら0に置き換え

// INSERT処理
if (filter_input(INPUT_POST, 'insert') === 'insert') {

    switch ($mes) {
        case 'clear':
            $chat->clear(); // ← 関数ではなくメソッドを呼ぶ
            $mes = "─ clear ─";
            break;
        case 'adminclear':
            $chat->adminClear(); // ← 同上
            $mes = "─ 管理者clear ─";
            break;
    }
    // insert処理が成功(true)だったら select() 関数を実行
    if ($chat->insert($hdn, $mes, $color)) {
        $chat->select($hdn, $color, $act); // ← 同上
    } else {
        // falseが返ったら✅連投防止処理
        $chat->ajax([
            'selects' => null,
            'user' => $chat->updateOnline($hdn, $color),
        ]);
    }
}

// SELECT処理
if ($chat->h(filter_input(INPUT_POST, 'select')) === 'select') {
    $act = $chat->h(filter_input(INPUT_POST, 'act'));

    // lastのinsertと同じIDだったらnullを返す
    if ($act != $chat->selectLastId()['id']) {
        $chat->select($hdn, $color, $act);
    } else {
        $chat->ajax([
            'selects' => null,
            'user' => $chat->updateOnline($hdn, $color),
        ]);
    }
}