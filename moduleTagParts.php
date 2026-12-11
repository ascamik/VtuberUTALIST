<?php
require_once 'DbMa.php';
require_once 'Encode.php';


function htmlTaglist($rank = 1) // for the dialog of tag-editor
{
    $rank = intval($rank);
    try {
        $db = getDb();
        //SELECT
        $s = $db->prepare('select tagid, tagname from tbtag WHERE tagrank >= :tagrank');
        $s->bindValue(':tagrank', $rank);
        $s->execute();
        while ($row = $s->fetch(PDO::FETCH_ASSOC)) {

            $tagid = e($row['tagid']);
            $tagname = e($row['tagname']);
            $html = <<<"EOD"
    <label class="btn-checkbox">
        <input type="checkbox" name="tagedit-chkd" value="{$tagid}">
        <span class="btn-content" title="{$tagname}">{$tagname}</span>
    </label>
EOD;
            print $html;
        }
    } catch (PDOException $e) {
        die("Error:{$e->getMessage()}");
    }
}


function htmlTaglistInUse($rank = 1) // for the area of tag-cloud
{
    $rank = intval($rank);
    try {
        $db = getDb();
        //SELECT
        $s = $db->prepare('SELECT tbtag.tagid, tagname,COUNT(*) AS count FROM tbtag JOIN tbsongtag on tbtag.tagid = tbsongtag.tagid WHERE tagrank >= :tagrank GROUP BY tbsongtag.tagid ORDER BY COUNT(*) DESC;');
        $s->bindValue(':tagrank', $rank);
        $s->execute();
        while ($row = $s->fetch(PDO::FETCH_ASSOC)) {

            $tagid = e($row['tagid']);
            $tagname = e($row['tagname']);
            $html = <<<"EOD"
    <label class="btn-checkbox">
        <input type="checkbox" name="tag-chkd" value="{$tagid}">
        <span class="btn-content" title="{$tagname}">{$tagname}</span>
    </label>
EOD;
            print $html;
        }
    } catch (PDOException $e) {
        die("Error:{$e->getMessage()}");
    }
}
