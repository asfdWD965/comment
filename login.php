<?php
require 'core.php';
initSessionSafe();

$x = $_SESSION['login_msg'] ?? '';
unset($_SESSION['login_msg']);

$saved_username = $_COOKIE['saved_username'] ?? '';
$saved_pwd = !empty($_COOKIE['saved_pwd']) ? base64_decode($_COOKIE['saved_pwd']) : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>用户登录</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-container">
    <h2>用户登录</h2>
    <form method="post" action="core.php?action=login" autocomplete="off">
        <input type="text" name="username" id="username" placeholder="请输入用户名/账号"
               value="<?php xssOut($saved_username); ?>">

        <input type="password" name="password" id="password" placeholder="请输入登录密码"
               value="<?php xssOut($saved_pwd); ?>">

        <div class="checkbox-row">
            <label>
                <input type="checkbox" name="remember_username" id="remember_username"
                       value="1" <?php if (!empty($saved_username)) echo 'checked'; ?>>
                记住用户名
            </label>
            <label>
                <input type="checkbox" name="remember_pwd" id="remember_pwd"
                       value="1" <?php if (!empty($saved_pwd)) echo 'checked'; ?>>
                记住密码
            </label>
        </div>

        <button type="submit">登录</button>

        <div class="links">
            <a href="forgot.php">忘记密码</a>
            <a href="index.php">注册账号</a>
        </div>
    </form>

    <p class="msg"><?php xssOut($x); ?></p>

    <script>
        // 获取【记住用户名】和【记住密码】的复选框元素
        const rUser = document.getElementById('remember_username');
        const rPwd = document.getElementById('remember_pwd');

        // 监听【记住密码】勾选状态变化
        rPwd.addEventListener('change', function () {
            // 如果勾选了记住密码，则自动勾选记住用户名（业务逻辑：记住密码必须先记住用户名）
            if (this.checked) {
                rUser.checked = true;
            }
        });

        // 监听【记住用户名】勾选状态变化
        rUser.addEventListener('change', function () {
            // 如果取消了记住用户名，则自动取消记住密码（业务逻辑：不记用户名则不能记密码）
            if (!this.checked) {
                rPwd.checked = false;
            }
        });
    </script>
</div>

</body>
</html>