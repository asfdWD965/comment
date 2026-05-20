<?php
require_once 'core.php';
initSessionSafe();

$msg = $_SESSION['forgot_msg'] ?? '';
unset($_SESSION['forgot_msg']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <title>密码找回重置</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-container">
    <h2>用户密码重置</h2>
    <form method="post" action="core.php?action=forgot_pwd">
        <input type="text" name="username" placeholder="请输入注册用户名">
        <input type="text" name="email" placeholder="请输入注册邮箱">
        <input type="password" name="new_pwd" placeholder="请输入新密码（8位以上，含大小写+数字+特殊字符）">
        <input type="password" name="new_pwd_confirm" placeholder="请再次输入新密码">

        <button type="submit">重置密码</button>

        <div class="links">
            <a href="login.php">返回登录</a>
        </div>
    </form>
    <p class="msg"><?php xssOut($msg); ?></p>
</div>

</body>
</html>