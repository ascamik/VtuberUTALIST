<?php
require_once 'DbMa.php';
require_once 'Encode.php';
require_once 'dbAu.php';

if (adminLoginChk()) {
    // ログインしているアカウントをチェック

} else {
    //403
    // header('Content-Type: text/plain; charset=UTF-8');
    // http_response_code(403);
    // exit('Forbidden');
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => 'Forbidden',
    ]);
    exit;
    //ここで終了
}

$tagname = trim($_POST['tagname'] ?? '');

if ($tagname === '') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => 'タグ名が空白または使えない文字列です',
    ]);
    exit;
}
try {
    $db = getDb();
    $s = $db->prepare("select count(*) from tbtag where tagname=:tagname");
    $s->bindValue(':tagname', $tagname);
    $s->execute();

    $exists = $s->fetchColumn() > 0;

    if ($exists) {
        //$checkSongExists = True;
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => '同じタグ名がすでにあります',
        ]);
        // error_log("$songid $arrng $exists");
        exit;
    }
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => "DBError:", //{$e->getMessage()}",
    ]);
}
//insert new tag

try {
    $db = getDb();
    $s = $db->prepare('INSERT INTO tbtag (tagname, tagrank) VALUES(:tagname, :tagrank)');
    $s->bindValue(':tagname', $tagname);
    $s->bindValue(':tagrank', 1);
    $s->execute();
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => "DBError:", //{$e->getMessage()}",
    ]);
}

header('Content-Type: application/json; charset=UTF-8');

echo json_encode([
    'success' => true,
    'message' => '登録が完了しました',
]);
