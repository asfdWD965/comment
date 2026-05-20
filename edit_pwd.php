<?php
require_once 'core.php';
initSessionSafe();
checkUserLogin();
$msg = $_SESSION['edit_pwd_msg'] ?? '';
unset($_SESSION['edit_pwd_msg']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <title>修改密码</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-container">
    <h2>修改密码</h2>
    <form method="post" action="core.php?action=edit_pwd">
        <input type="password" name="old_pwd" placeholder="请输入当前原密码">
        <input type="password" name="new_pwd" placeholder="请输入新密码（8位以上，含大小写+数字+特殊字符）">
        <input type="password" name="new_pwd_confirm" placeholder="请再次输入新密码进行确认">

        <button type="submit">修改密码</button>

        <div class="links">
            <a href="comment.php">返回留言板</a>
        </div>
    </form>
    <p class="msg"><?php xssOut($msg); ?></p>
</div>

</body>
</html>