<?php
require_once 'DbMa.php';
require_once 'dbAu.php';



if (adminLoginChk()) {
    // ログインしているアカウントをチェック

} else {
    //403
    header('Content-Type: text/plain; charset=UTF-8');
    http_response_code(403);
    exit('Forbidden');
    // header('Content-Type: application/json; charset=UTF-8');
    // echo json_encode([
    //     'success' => false,
    //     'message' => 'Forbidden',
    // ]);
    // exit;
    // ここで終了
}


header('Content-Type: text/plain; charset=UTF-8');

// POST以外は拒否
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST only');
}

// PDO接続
$pdo = getDb();

// 曲ID・枝番
$songid = filter_var(
    $_POST['songid'] ?? null,
    FILTER_VALIDATE_INT
);

$arrng = filter_var(
    $_POST['arrng'] ?? null,
    FILTER_VALIDATE_INT
);

if (
    $songid === false || $songid === null || $songid <= 0 ||
    $arrng === false || $arrng === null || $arrng < 0
) {
    http_response_code(400);
    exit('Invalid songid or arrng');
}

// タグID配列
$tags = $_POST['tags'] ?? [];

if (!is_array($tags)) {
    http_response_code(400);
    exit('Invalid tags');
}

// 整数のタグIDだけを受け付ける
$tagids = [];

foreach ($tags as $tag) {

    if (!is_string($tag) || !ctype_digit($tag)) {
        http_response_code(400);
        exit('Invalid tag ID');
    }

    $id = filter_var($tag, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        http_response_code(400);
        exit('Invalid tag ID');
    }

    $tagids[] = $id;
}

// 重複除去
$tagids = array_values(array_unique($tagids));





try {

    $pdo->beginTransaction();

    // --------------------------------
    // タグIDの存在確認
    // --------------------------------

    if (!empty($tagids)) {

        $placeholders = implode(
            ',',
            array_fill(0, count($tagids), '?')
        );

        $sql = "SELECT tagid
                  FROM tbtag
                 WHERE tagid IN ($placeholders)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($tagids);

        $validTags = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        // 送信されたIDがすべて存在するか確認
        if (count($validTags) !== count($tagids)) {
            throw new RuntimeException('Unknown tag ID');
        }
    }

    // --------------------------------
    // 現在登録されているタグIDを取得
    // --------------------------------

    $stmt = $pdo->prepare(
        'SELECT tagid
           FROM tbsongtag
          WHERE songid = ? AND arrng = ?'
    );

    $stmt->execute([$songid, $arrng]);

    $currentTags = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );

    // --------------------------------
    // チェックOFFになったタグを削除
    // --------------------------------

    $deleteTags = array_diff($currentTags, $tagids);

    if (!empty($deleteTags)) {

        $placeholders = implode(
            ',',
            array_fill(0, count($deleteTags), '?')
        );

        $sql = "DELETE FROM tbsongtag
                 WHERE songid = ?
                   AND arrng = ?
                   AND tagid IN ($placeholders)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute(array_merge(
            [$songid, $arrng],
            array_values($deleteTags)
        ));
    }

    // --------------------------------
    // 新規タグ登録（既存ならscore維持）
    // --------------------------------

    $stmt = $pdo->prepare(
        'INSERT INTO tbsongtag
            (songid, arrng, tagid, score)
         VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE tagid = tagid'
    );





    foreach ($tagids as $tagid) {

        $stmt->execute([$songid, $arrng, $tagid]);
    }

    $pdo->commit();

    echo 'OK';
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(
        $e instanceof RuntimeException ? 400 : 500
    );

    echo $e instanceof RuntimeException
        ? 'Invalid tag ID'
        : 'DB update error';
}
