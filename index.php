<?php

//パスワード関連　追加　▲▲▲

// ----------------------------
// 1 DB 接続
// ----------------------------
$dsn = 'mysql:dbname=XXX;host=localhost';
$user = 'testuser';
$password = 'YYY';
$pdo = new PDO($dsn, $user, $password, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_WARNING));

// ----------------------------
// 2 新規投稿・編集・削除処理（POST受信）
// ----------------------------
$edit_id = ""; 
$edit_name = ""; 
$edit_comment = ""; 
$edit_password = ""; //▲▲▲ 編集時にフォームに表示するパスワード

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 新規投稿または編集実行　submit_postが押された　
    if (isset($_POST['submit_post'])) { 
        $name = $_POST['name'];
        $comment = $_POST['comment'];
        $password = $_POST['password']; //▲▲▲ 新規投稿・編集時のパスワード
        $edit_hidden_id = $_POST['edit_id']; //hiddenでedit_id

        if ($edit_hidden_id !== '') { //編集実行　edit_idありのとき
            $sql = "UPDATE m5_4_TABLE SET name=:name, comment=:comment WHERE id=:id AND password=:password";  //▲▲▲　IDパスワードが一致 WHERE
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':name', $name, PDO::PARAM_STR);
            $stmt->bindParam(':comment', $comment, PDO::PARAM_STR);
            $stmt->bindParam(':password', $password, PDO::PARAM_STR); //▲▲▲
            $stmt->bindParam(':id', $edit_hidden_id, PDO::PARAM_INT);
            $stmt->execute();
        } else { // 新規投稿実行　edit_idないとき
            if ($name !== '' && $comment !== '' && $password !== '') { //▲▲▲
                $sql = "INSERT INTO m5_4_TABLE (name, comment, date, password) VALUES (:name, :comment, NOW(), :password)"; //▲▲▲
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':name', $name, PDO::PARAM_STR);
                $stmt->bindParam(':comment', $comment, PDO::PARAM_STR);
                $stmt->bindParam(':password', $password, PDO::PARAM_STR); //▲▲▲
                $stmt->execute();
            }
        }
    }

    // 削除フォーム実行
    if (isset($_POST['submit_delete'])) {
        $delete_id = $_POST['delete_id'];
        $delete_password = $_POST['delete_password']; //▲▲▲ 削除時のパスワード
        if ($delete_id !== '' && $delete_password !== '') { //▲▲▲ パスワードも必須
            $sql = "DELETE FROM m5_4_TABLE WHERE id = :id AND password = :password"; //▲▲▲　IDパスワードが一致 WHERE
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $delete_id, PDO::PARAM_INT);
            $stmt->bindParam(':password', $delete_password, PDO::PARAM_STR); //▲▲▲
            $stmt->execute();
        }
    }

    // 編集番号指定フォーム　edit_idセットする（次工程で編集判定に）　→selectされたレコードは新規投稿/編集フォームに表示　
    if (isset($_POST['submit_edit'])) { //▲▲▲ 編集対象番号送信フォーム
        $edit_id = $_POST['edit_target_id'];
        $edit_password_input = $_POST['edit_target_password']; //▲▲▲ 編集対象番号送信時のパスワード
        if ($edit_id !== '' && $edit_password_input !== '') { //▲▲▲
            $sql = "SELECT * FROM m5_4_TABLE WHERE id = :id AND password = :password"; //▲▲▲　
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $edit_id, PDO::PARAM_INT);
            $stmt->bindParam(':password', $edit_password_input, PDO::PARAM_STR); //▲▲▲
            $stmt->execute();
            $row = $stmt->fetch();//一致する投稿を1件取り出す　該当なければ false
            if ($row) {//番号もパスワードも一致したときの処理
                $edit_name = $row['name']; 
                $edit_comment = $row['comment']; 
                $edit_password = $row['password']; //▲▲▲ 編集対象のパスワードをフォームに表示
            } else {
                $edit_id = ""; //▲▲▲ パスワード不一致時は編集不可
            }
        }
    }
}

// ----------------------------
// 3 投稿リストの取得
// ----------------------------
$sql = "SELECT * FROM m5_4_TABLE ORDER BY id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$results = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>DBをつかった簡易掲示板（編集・削除・パスワード機能付き）</title>
</head>
<body>

<h2>新規投稿／投稿編集</h2><!--編集対象としてselectされたものはvalueでフォームに表示-->
<form action="" method="post">
    名前: <input type="text" name="name" value="<?php echo $edit_name; ?>"> 
    コメント: <input type="text" name="comment" value="<?php echo $edit_comment; ?>"> 
    パスワード: <input type="password" name="password" value="<?php echo $edit_password; ?>"> <!--▲▲▲ パスワードついか -->
    <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>"><!--hiddenで フォームに含むがブラウザ上では見えない-->
    <button type="submit" name="submit_post">送信</button>
</form>

<br>
<h3>編集する投稿をえらぶ</h3>
<form action="" method="post">
    投稿番号は？: <input type="number" name="edit_target_id">
    パスワードは？: <input type="password" name="edit_target_password"> <!--▲▲▲ 編集用　パスワード追加 -->
    <button type="submit" name="submit_edit">編集</button>
</form>

<h3>削除する投稿をえらぶ</h3>
<form action="" method="post">
    投稿番号は？: <input type="number" name="delete_id">
    パスワードは？: <input type="password" name="delete_password"> <!--▲▲▲ 削除用　パスワード追加 -->
    <button type="submit" name="submit_delete">削除</button>
</form>

<br><br>
<h2>投稿一覧</h2>
<table border="1" cellpadding="7" cellspacing="0">
<tr bgcolor="lime">
    <th>投稿番号</th>
    <th>名前</th>
    <th>コメント</th>
    <th>投稿日時</th>
</tr>

<?php
foreach ($results as $row) {
    echo '<tr>';
    echo '<td>' . $row['id'] . '</td>';
    echo '<td>' . $row['name'] . '</td>';
    echo '<td>' . $row['comment'] . '</td>';
    echo '<td>' . $row['date'] . '</td>';
    echo '</tr>';
}
?>

</table>
</body>
</html>
