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

if (mb_strlen($tagname, 'UTF-8') > 100) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => 'タグ名が長すぎます(最大100文字)',
    ]);
    exit;
}


$cmd = $_POST['cmd'] ?? '';
$commands = ['A', 'D', 'R0', 'R1'];
if (!(in_array($cmd, $commands, true))) {
    // 不正なコマンド;
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => '指示が判別できません',
    ]);
    exit;
}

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
    $count = intval($s->fetchColumn());

    $tagid = 0;
    if ($count === 1) {
        $db = getDb();
        $s = $db->prepare("select tagid from tbtag where tagname=:tagname");
        $s->bindValue(':tagname', $tagname);
        $s->execute();
        $tagid = intval($s->fetchColumn());
    }
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => "DBError:", //{$e->getMessage()}",
    ]);
}
//insert new tag

if ($count === 0) {
    if ($cmd == 'A') {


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
        exit;
    } else { //$cmd is not 'A'
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => '指定したタグ名はありません',
        ]);

        exit;
    }
} elseif ($count === 1) {
    if ($cmd === 'D') {
        try {
            //Check if the tag is in use with any song(s)
            $db = getDb();
            $s = $db->prepare("select count(*) from tbsongtag where tagid=:tagid");
            $s->bindValue(':tagid', $tagid);
            $s->execute();
            $taggedsongscount = intval($s->fetchColumn());
            if ($taggedsongscount > 0) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'このタグは曲で使われています',
                ]);
                exit;
            }
            // delete tag
            $s = $db->prepare('DELETE from tbtag where where tagname=:tagname');
            $s->bindValue(':tagname', $tagname);
            $s->execute();
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'message' => '削除が完了しました',
            ]);
            exit;
        } catch (PDOException $e) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => "DBError:", //{$e->getMessage()}",
            ]);
        }
    } elseif ($cmd === 'R1' || $cmd === 'R0') {

        $rankmap = [
            'R1' => 1,
            'R0' => 0,
        ];
        $newrank = $rankmap[$cmd];

        try {
            $db = getDb();
            $s = $db->prepare('UPDATE tbtag SET tagrank=:tagrank WHERE tagid=:tagid');
            $s->bindValue(':tagrank', $newrank);
            $s->bindValue(':tagid', $tagid);
            $s->execute();
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'message' => '変更が完了しました',
            ]);
            exit;
        } catch (PDOException $e) {

            echo json_encode([
                'success' => false,
                'message' => "DBError:", //{$e->getMessage()}",
            ]);
            exit;
        }
    } else { // $cmd==='A'
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => '指定したタグ名は既にあります',
        ]);

        exit;
    }
} else {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => '指定したタグ名のタグIDが2以上あるようです。タグ名は重複してはいけません。データベースを手動で修正してください',
    ]);

    exit;
}
