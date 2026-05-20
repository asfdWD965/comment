<?php
require_once 'core.php';
initSessionSafe();

$x = $_SESSION['reg_msg'] ?? '';
unset($_SESSION['reg_msg']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>用户注册-密码安全验证</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-container">
    <h2>用户注册账号</h2>
    <form method="post" action="core.php?action=register" autocomplete="off">
        <input type="text" name="username" placeholder="请输入注册用户名">
        <input type="password" name="password" placeholder="请输入密码（8位以上，含大小写+数字+特殊字符）">
        <input type="password" name="confirm_pwd" placeholder="请再次输入密码进行确认">
        <input type="text" name="email" placeholder="请输入邮箱（示例：123@qq.com）">

        <button type="submit">立即注册账号</button>

        <div class="links">
            <a href="login.php">已有账号？去登录</a>
        </div>
    </form>
    <p class="msg"><?php  xssOut($x); ?></p>
</div>

</body>
</html>