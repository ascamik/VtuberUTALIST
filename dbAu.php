<?php
// for PHPAuth
require __DIR__ . '/vendor/autoload.php';
require_once '/home/krsstmgr/Secret.php';
try {
    $dbh = new PDO("mysql:host=localhost;dbname=phpauthdb;charset=utf8mb4", $PAUSR, $PAPAS);
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 設定クラスと認証クラスの初期化
    $config = new \PHPAuth\Config($dbh);
    $auth = new \PHPAuth\Auth($dbh, $config);
} catch (PDOException $e) {
    die("データベース接続エラー: " . $e->getMessage());
}


function adminLoginChk()
{
    global $auth;
    return $auth->isLogged();
}

function loginUseAcount()
{
    global $auth;
    return $auth->getCurrentSessionUserInfo();
}

function htmlNavibarLoginChk($maskAcc = 1)
{
    if (adminLoginChk()) {
        // ログインしているアカウントをチェック
        $user = loginUseAcount();
        $userEmail = $user['email'];
        if ($maskAcc) {
            $userEmail = mb_substr($userEmail, 0, 1) . "******";
        }
        putHtmlNavibarV2('admin');
        print "<div class=\"normalmessage\">アカウント {$userEmail} でログインしています</div>";
        return 'ok'; //ログイン時の戻り値を呼び出し側で確認してください（予期しないエラー時の未ログイン防止）
    } else {
        putHtmlNavibarV2();
        print "<div class=\"normalmessage\">ログインしていません</div>\n\n";
        print "<div class=\"normalmessage\"><a href=\"sen_nowusr.php\">ログインはこちら</a></div>\n\n";
        // $admin = '';

        putHtmlContainerClose();
        exit;
        // ここで終了
    }
}
