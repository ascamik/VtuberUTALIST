const dialog = document.getElementById('tagCreateDialog');
const link = document.getElementById('create-tag');
link.addEventListener('click', (e) => {
    e.preventDefault(); // ページ移動などのデフォルト動作を止める
    dialog.showModal();
    tagname.value = '';
});
//閉じる
closeCreateTagBtn.addEventListener('click', () => {
    dialog.close();
});

//作成
saveNewTagBtn.addEventListener('click', async () => {

    const formData = new FormData();

    formData.append('tagname', tagname.value);
    formData.append('cmd', cmd.value);


    if (tagname.value == '') {

        alert('タグの名前を入力してください');
        return;
    }
    const input = tagname.value;
    // 改行を統一し、絵文字も1文字としてカウント
    const normalized = input.replace(/\r\n|\r/g, '\n');
    const charCount = [...normalized].length;

    if (charCount > 100) {
        alert('長過ぎます。最大100文字以内ですが、できるだけ簡潔にしてください');
        return;
    }





    const response =
        await fetch(
            'tagmasterapi.php',
            {
                method: 'POST',
                body: formData
            }
        );

    const result =
        await response.json();

    if (!result.success) {
        alert(result.message);
        return;
    } else {
        alert(result.message);
    }
    dialog.close();
    //reload とくにタグ編集モーダルから開いた場合のために
    location.reload();
});


//タグ編集ダイアログを開く

const tagDialog = document.getElementById('tagEditDialog');

document.querySelectorAll('.edit-tag-btn').forEach(button => {
    button.addEventListener('click', () => {

        // ボタンの親にあるsong-rowを取得
        const row = button.closest('.song-row');

        if (!row) return;

        // 行のdata属性を取得
        const songid = row.dataset.songid;
        const arrng = row.dataset.arrng;

        // 曲名を取得（最初のセル内のa要素）
        const sname = row.querySelector('.cell a[href^="shistory.php"]')
            ?.textContent.trim() ?? '';

        // readonly項目にセット
        document.getElementById('songid').value = songid;
        document.getElementById('arrng').value = arrng;
        document.getElementById('sname').value = sname;

        // data-tagsを取得（スペース区切り）
        const tags = (row.dataset.tags || '')
            .split(/\s+/)
            .filter(tag => /^\d+$/.test(tag));

        // すべてのcheckboxを設定
        tagDialog.querySelectorAll('input[name="tagedit-chkd"]')
            .forEach(chk => {
                chk.checked = tags.includes(chk.value);
            });

        // ダイアログを開く
        tagDialog.showModal();
    });
});


//送信処理

document.getElementById('saveEditTagBtn')
    .addEventListener('click', async () => {

        const formData = new FormData();

        // 曲情報
        formData.append('songid',
            document.getElementById('songid').value);

        formData.append('arrng',
            document.getElementById('arrng').value);

        // チェックされているタグIDを取得
        const checkedTags = tagDialog.querySelectorAll(
            'input[name="tagedit-chkd"]:checked'
        );

        checkedTags.forEach(chk => {
            formData.append('tags[]', chk.value);
        });

        try {
            const response = await fetch('tagupdateapi.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error: ${response.status}`);
            }

            const result = await response.text();

            // サーバー側の処理結果に応じて変更可能
            if (result.trim() === 'OK') {
                tagDialog.close();
                //   location.reload(); //連続登録作業にはリロードない方が良いか
            } else {
                alert('タグの更新に失敗しました。\n' + result);
            }

        } catch (error) {
            console.error(error);
            alert('通信エラーが発生しました。');
        }
    });

//キャンセルボタン
document.getElementById('closeEditTagBtn')
    .addEventListener('click', () => {
        tagDialog.close();
    });

//新規タグ作成ボタン    
document.getElementById('openAddTagBtn')
    .addEventListener('click', () => {
        // tagDialog.close();
        dialog.showModal();
        tagname.value = '';
    });
