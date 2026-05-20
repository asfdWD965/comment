<?php

function initSessionSafe()
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set("session.cookie_httponly", 1);
        ini_set("session.cookie_samesite", "Lax");
        session_start();
    }
}

function checkUserLogin()
{
    initSessionSafe();
    if (empty($_SESSION['username'])) {
        header("location:login.php");
        exit;
    }
}

function checkAdminRole()
{
    checkUserLogin();
    if ($_SESSION['role'] !== 'admin') {
        header("location:login.php");
        exit;
    }
}

function xssOut($str)
{
    echo htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function checkPwdComplex($pwd)
{
    $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/';
    return preg_match($pattern, $pwd);
}

function test_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

$host = "localhost";
$dbname = "school";
$user = "root";
$password = "200528";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (PDOException $e) {
    die("数据库连接失败，请检查配置稍后重试");
}

define('PAGE_SIZE', 5);

function getPaginatedData($pdo, $table, $order_by, $page, $where = '', $params = [])
{
    $page = max(1, (int)$page);
    $offset = ($page - 1) * PAGE_SIZE;

    $count_sql = "SELECT COUNT(*) AS total FROM `{$table}`" . ($where ? " WHERE {$where}" : "");
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total = $count_stmt->fetchColumn();
    $total_page = max(1, ceil($total / PAGE_SIZE));

    $data_sql = "SELECT * FROM `{$table}`" . ($where ? " WHERE {$where}" : "") . " ORDER BY {$order_by} LIMIT " . (int)$offset . ", " . (int)PAGE_SIZE;
    $data_stmt = $pdo->prepare($data_sql);
    $data_stmt->execute($params);
    $data = $data_stmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'total' => $total,
        'total_page' => $total_page,
        'data' => $data
    ];
}

function renderPagination($current_page, $total_page, $base_url)
{
    $html = '<div style="margin: 20px 0;text-align: center;">';

    if ($current_page > 1) {
        $html .= '<a href="' . $base_url . '1" style="margin:0 5px;">首页</a>';
        $html .= '<a href="' . $base_url . ($current_page - 1) . '" style="margin:0 5px;">上一页</a>';
    }

    $html .= '<span style="margin:0 10px;">第 ' . $current_page . ' 页 / 共 ' . $total_page . ' 页</span>';

    if ($current_page < $total_page) {
        $html .= '<a href="' . $base_url . ($current_page + 1) . '" style="margin:0 5px;">下一页</a>';
        $html .= '<a href="' . $base_url . $total_page . '" style="margin:0 5px;">末页</a>';
    }

    $html .= '</div>';
    return $html;
}

function safeFileUpload($input_name, $save_dir, $allowed_exts, $max_size_mb, $file_prefix = '')
{
    if (!isset($_FILES[$input_name]) || $_FILES[$input_name]['error'] === UPLOAD_ERR_NO_FILE) {
        return [true, '', ''];
    }

    if ($_FILES[$input_name]['error'] !== UPLOAD_ERR_OK) {
        return [false, '文件上传异常', ''];
    }

    $file = $_FILES[$input_name];

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_exts)) {
        return [false, "仅允许" . implode('/', $allowed_exts) . "格式", ''];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $mime_map = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif'
    ];
    $allowed_mime = array_intersect_key($mime_map, array_flip($allowed_exts));
    if (!in_array($type, $allowed_mime)) {
        return [false, "不是合法图片文件", ''];
    }

    if (!@getimagesize($file['tmp_name'])) {
        return [false, "不是真实图片", ''];
    }

    if ($file['size'] > $max_size_mb * 1024 * 1024) {
        return [false, "超过{$max_size_mb}MB限制", ''];
    }

    $new_name = $file_prefix . bin2hex(random_bytes(16)) . '.' . $extension;
    is_dir($save_dir) || mkdir($save_dir, 0755, true);
    $save_path = $save_dir . "/" . $new_name;

    move_uploaded_file($file['tmp_name'], $save_path);
    return [true, "上传成功", $save_path];
}

$action = $_REQUEST['action'] ?? '';

if ($action == 'logout') {
    initSessionSafe();
    session_abort();
    $_SESSION = array();
    session_unset();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();

    header("Location: login.php");
    exit();
}
if ($action == 'register' && $_SERVER["REQUEST_METHOD"] == "POST") {
    initSessionSafe();
    $username = test_input($_POST['username']);
    $password = test_input($_POST['password']);
    $confirm_pwd = test_input($_POST['confirm_pwd']);
    $email = test_input($_POST['email']);

    $_SESSION['reg_msg'] = '';
    $_SESSION['reg_color'] = 'red';

    if (empty($username) || empty($password) || empty($confirm_pwd) || empty($email)) {
        $_SESSION['reg_msg'] = "用户名、密码、确认密码、邮箱不能为空";
    } elseif ($password !== $confirm_pwd) {
        $_SESSION['reg_msg'] = "两次输入的密码不一致，请重新输入";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['reg_msg'] = "邮箱格式不正确";
    } elseif (!checkPwdComplex($password)) {
        $_SESSION['reg_msg'] = "密码需≥8位，含大小写+数字+特殊字符";
    } else {
        $chk = $pdo->prepare("SELECT id FROM user WHERE username=:u OR email=:e");
        $chk->execute([':u' => $username, ':e' => $email]);

        if ($chk->fetch()) {
            $_SESSION['reg_msg'] = "用户名或邮箱已注册";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO user(username,password,email,role,avatar,create_time)VALUES(:u,:p,:e,'user','',NOW())");
            $ins->execute([':u' => $username, ':p' => $hash, ':e' => $email]);

            $_SESSION['reg_msg'] = '注册成功，请登录！';
            header("refresh:2;url=login.php");
            exit;
        }
    }

    header("location:index.php");
    exit;
}

if ($action == 'login' && $_SERVER["REQUEST_METHOD"] == "POST") {
    initSessionSafe();
    $username = test_input($_POST['username']);
    $password = test_input($_POST['password']);

    $_SESSION['login_msg'] = '';

    if (empty($username) || empty($password)) {
        $_SESSION['login_msg'] = "请输入账号密码";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM user WHERE username=:u");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];

            $remember_user = isset($_POST['remember_username']) ? 1 : 0;
            $remember_pwd = isset($_POST['remember_pwd']) ? 1 : 0;
            $cookie_time = time() + 3600 * 24 * 7;
            $cookie_clear = time() - 3600;

            if ($remember_user == 1) {
                setcookie("saved_username", $username, $cookie_time, "/");
            } else {
                setcookie("saved_username", "", $cookie_clear, "/");
            }

            if ($remember_pwd == 1 && $remember_user == 1) {
                setcookie("saved_pwd", base64_encode($password), $cookie_time, "/");
            } else {
                setcookie("saved_pwd", "", $cookie_clear, "/");
            }

            header("location:comment.php");
            exit;
        } else {
            $_SESSION['login_msg'] = "账号或密码错误";
        }
    }

    header("location:login.php");
    exit;
}

if ($action == 'edit_pwd' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkUserLogin();
    $old_pwd = test_input($_POST['old_pwd']);
    $new_pwd = test_input($_POST['new_pwd']);
    $new_pwd_confirm = test_input($_POST['new_pwd_confirm']);

    $_SESSION['edit_pwd_msg'] = '';

    if (empty($old_pwd) || empty($new_pwd) || empty($new_pwd_confirm)) {
        $_SESSION['edit_pwd_msg'] = "原密码、新密码、确认新密码不能为空";
    } elseif ($new_pwd !== $new_pwd_confirm) {
        $_SESSION['edit_pwd_msg'] = "两次输入的新密码不一致，请重新输入";
    } elseif (!checkPwdComplex($new_pwd)) {
        $_SESSION['edit_pwd_msg'] = "新密码复杂度不达标";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM user WHERE username=:u");
        $stmt->execute([':u' => $_SESSION['username']]);
        $user = $stmt->fetch();

        if (password_verify($old_pwd, $user['password'])) {
            $hash = password_hash($new_pwd, PASSWORD_DEFAULT);
            $up = $pdo->prepare("UPDATE user SET password=:p WHERE username=:u");
            $up->execute([':p' => $hash, ':u' => $_SESSION['username']]);

            $_SESSION['edit_pwd_msg'] = "密码修改成功，请重新登录";
            session_destroy();
            header("refresh:2;url=login.php");
            exit;
        } else {
            $_SESSION['edit_pwd_msg'] = "原密码错误";
        }
    }

    header("location:edit_pwd.php");
    exit;
}

if ($action == 'forgot_pwd' && $_SERVER["REQUEST_METHOD"] == "POST") {
    initSessionSafe();
    $username = test_input($_POST['username']);
    $email = test_input($_POST['email']);
    $new_pwd = test_input($_POST['new_pwd']);
    $new_pwd_confirm = test_input($_POST['new_pwd_confirm']);

    $_SESSION['forgot_msg'] = '';

    if (empty($username) || empty($email) || empty($new_pwd) || empty($new_pwd_confirm)) {
        $_SESSION['forgot_msg'] = "用户名、邮箱、新密码、确认新密码不能为空";
    } elseif ($new_pwd !== $new_pwd_confirm) {
        $_SESSION['forgot_msg'] = "两次输入的新密码不一致，请重新输入";
    } elseif (!checkPwdComplex($new_pwd)) {
        $_SESSION['forgot_msg'] = "新密码复杂度不达标";
    } else {
        $chk = $pdo->prepare("SELECT id FROM user WHERE username=:u AND email=:e");
        $chk->execute([':u' => $username, ':e' => $email]);

        if ($chk->fetch()) {
            $hash = password_hash($new_pwd, PASSWORD_DEFAULT);
            $up = $pdo->prepare("UPDATE user SET password=:p WHERE username=:u AND email=:e");
            $up->execute([':p' => $hash, ':u' => $username, ':e' => $email]);

            $_SESSION['forgot_msg'] = "密码重置成功，即将跳转登录页";
            header("refresh:2;url=login.php");
            exit;
        } else {
            $_SESSION['forgot_msg'] = "用户名邮箱不匹配";
        }
    }

    header("location:forgot.php");
    exit;
}

if ($action == 'msg_add' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkUserLogin();
    $username = test_input($_POST["username"]);
    $content = test_input($_POST["content"]);

    $userid_stmt = $pdo->prepare("SELECT id FROM user WHERE username=:username");
    $userid_stmt->execute([':username' => $_SESSION['username']]);
    $user_id = $userid_stmt->fetchColumn();

    $_SESSION['comment_msg'] = '';

    if (empty($username) || empty($content)) {
        $_SESSION['comment_msg'] = "昵称和留言内容不能为空";
    } else {
        $upload = safeFileUpload('upfile', 'upload', ['jpg', 'jpeg', 'png', 'gif'], 2);
        $img = $upload[0] ? $upload[2] : "";

        $ins = $pdo->prepare("INSERT INTO messages(user_id,username,content,image_path,create_time)VALUES(:uid,:u,:c,:img,NOW())");
        $ins->execute([':uid' => $user_id, ':u' => $username, ':c' => $content, ':img' => $img]);

        $_SESSION['comment_msg'] = "留言发布成功";
    }

    header("location:comment.php");
    exit;
}

if ($action == 'reply_add' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkUserLogin();
    $msg_id = test_input($_POST['msg_id']);
    $reply_content = test_input($_POST['reply_content']);
    $uname = $_SESSION['username'];

    $_SESSION['comment_msg'] = '';

    if (!empty($msg_id) && !empty($reply_content)) {
        $ins = $pdo->prepare("INSERT INTO message_reply(msg_id,reply_username,reply_content,reply_time)VALUES(:mid,:un,:con,NOW())");
        $ins->execute([':mid' => $msg_id, ':un' => $uname, ':con' => $reply_content]);

        $_SESSION['comment_msg'] = "回复成功";
    } else {
        $_SESSION['comment_msg'] = "回复内容不能为空";
    }

    header("location:comment.php");
    exit;
}

if ($action == 'del_msg' && !empty($_GET['id'])) {
    checkUserLogin();
    $id = (int)test_input($_GET['id']);
    $login_user = $_SESSION['username'];
    $login_role = $_SESSION['role'];

    $chk = $pdo->prepare("SELECT username FROM messages WHERE id=:id");
    $chk->execute([':id' => $id]);
    $msg_user = $chk->fetchColumn();

    if (!empty($msg_user) && ($login_role == 'admin' || $msg_user == $login_user)) {
        $del = $pdo->prepare("DELETE FROM messages WHERE id=:id");
        $del->execute([':id' => $id]);
    }

    $from = $_GET['from'] ?? '';
    if ($from == 'admin') {
        header("location:admin.php");
    } else {
        header("location:comment.php");
    }
    exit;
}

if ($action == 'del_reply' && !empty($_GET['reply_id'])) {
    checkUserLogin();
    $rid = (int)test_input($_GET['reply_id']);
    $login_user = $_SESSION['username'];
    $login_role = $_SESSION['role'];

    $chk = $pdo->prepare("SELECT reply_username FROM message_reply WHERE id=:rid");
    $chk->execute([':rid' => $rid]);
    $ruser = $chk->fetchColumn();

    if (!empty($ruser) && ($login_role == 'admin' || $ruser == $login_user)) {
        $del = $pdo->prepare("DELETE FROM message_reply WHERE id=:rid");
        $del->execute([':rid' => $rid]);

        if ($login_role == 'admin') {
            file_put_contents("admin_log.txt", date('Y-m-d H:i:s') . " 管理员删除回复ID{$rid}\r\n", FILE_APPEND);
        }
    }

    $from = $_GET['from'] ?? '';
    if ($from == 'admin') {
        header("location:admin.php");
    } else {
        header("location:comment.php");
    }
    exit;
}

if ($action == 'admin_upload_avatar' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkAdminRole();
    $uname = $_SESSION['username'];

    $uid_stmt = $pdo->prepare("SELECT id FROM user WHERE username=:u");
    $uid_stmt->execute([':u' => $uname]);
    $uid = $uid_stmt->fetchColumn();

    $upload = safeFileUpload('avatar_file', 'avatar', ['jpg', 'jpeg', 'png'], 2, 'avatar_');

    if (!$upload[0]) {
        $_SESSION['admin_msg'] = $upload[1];
    } else {
        $up = $pdo->prepare("UPDATE user SET avatar=:av WHERE id=:id");
        $up->execute([':av' => $upload[2], ':id' => $uid]);

        file_put_contents("admin_log.txt", date('Y-m-d H:i:s') . " 管理员{$uname}修改头像\r\n", FILE_APPEND);
        $_SESSION['admin_msg'] = "头像上传成功";
    }

    header("refresh:1;url=admin.php");
    exit;
}

if ($action == 'admin_add_user' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkAdminRole();
    $add_username = test_input($_POST['add_username']);
    $add_email = test_input($_POST['add_email']);
    $add_pwd = test_input($_POST['add_pwd']);
    $add_pwd_confirm = test_input($_POST['add_pwd_confirm']);

    if (empty($add_username) || empty($add_email) || empty($add_pwd) || empty($add_pwd_confirm)) {
        $_SESSION['admin_msg'] = "用户名、邮箱、密码、确认密码不能为空";
    } elseif ($add_pwd !== $add_pwd_confirm) {
        $_SESSION['admin_msg'] = "两次输入的密码不一致，请重新输入";
    } elseif (!filter_var($add_email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['admin_msg'] = "邮箱格式错误";
    } elseif (!checkPwdComplex($add_pwd)) {
        $_SESSION['admin_msg'] = "密码复杂度不达标";
    } else {
        $chk = $pdo->prepare("SELECT id FROM user WHERE username=:u OR email=:e");
        $chk->execute([':u' => $add_username, ':e' => $add_email]);

        if ($chk->fetch()) {
            $_SESSION['admin_msg'] = "用户名或邮箱已存在";
        } else {
            $hash = password_hash($add_pwd, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO user(username,password,email,role,avatar,create_time)VALUES(:u,:p,:e,'user','',NOW())");
            $ins->execute([':u' => $add_username, ':p' => $hash, ':e' => $add_email]);

            file_put_contents("admin_log.txt", date('Y-m-d H:i:s') . " 管理员新增用户{$add_username}\r\n", FILE_APPEND);
            $_SESSION['admin_msg'] = "新增用户成功";
        }
    }

    header("refresh:1;url=admin.php");
    exit;
}

if ($action == 'admin_edit_user_pwd' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkAdminRole();
    $edit_pwd_id = (int)test_input($_POST['edit_user_pwd_id']);
    $new_user_pwd = test_input($_POST['new_user_pwd']);
    $new_user_pwd_confirm = test_input($_POST['new_user_pwd_confirm']);

    $chk_admin = $pdo->prepare("SELECT id FROM user WHERE id=:id AND role='admin'");
    $chk_admin->execute([':id' => $edit_pwd_id]);

    if ($chk_admin->fetch()) {
        echo "<script>alert('禁止修改超级管理员密码');location.href='admin.php'</script>";
        exit;
    } elseif (empty($new_user_pwd) || empty($new_user_pwd_confirm)) {
        echo "<script>alert('新密码和确认密码不能为空');location.href='admin.php'</script>";
        exit;
    } elseif ($new_user_pwd !== $new_user_pwd_confirm) {
        echo "<script>alert('两次输入的新密码不一致，请重新输入');location.href='admin.php'</script>";
        exit;
    } elseif (!checkPwdComplex($new_user_pwd)) {
        echo "<script>alert('密码复杂度不达标');location.href='admin.php'</script>";
        exit;
    } else {
        $hash = password_hash($new_user_pwd, PASSWORD_DEFAULT);
        $up = $pdo->prepare("UPDATE user SET password=:p WHERE id=:id");
        $up->execute([':p' => $hash, ':id' => $edit_pwd_id]);

        file_put_contents("admin_log.txt", date('Y-m-d H:i:s') . " 管理员重置用户ID{$edit_pwd_id}密码\r\n", FILE_APPEND);
        $_SESSION['admin_msg'] = "用户密码重置成功";
    }

    header("refresh:1;url=admin.php");
    exit;
}

if ($action == 'admin_edit_role' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkAdminRole();
    $edit_id = (int)test_input($_POST["edit_role_id"]);
    $new_role = test_input($_POST["new_role"]);

    $chk_admin = $pdo->prepare("SELECT username FROM user WHERE id=:id AND role='admin'");
    $chk_admin->execute([':id' => $edit_id]);

    if (!$chk_admin->fetch() && in_array($new_role, ['admin', 'user'])) {
        $up = $pdo->prepare("UPDATE user SET role=:r WHERE id=:id");
        $up->execute([':r' => $new_role, ':id' => $edit_id]);

        file_put_contents("admin_log.txt", date('Y-m-d H:i:s') . " 管理员修改用户ID{$edit_id}权限为{$new_role}\r\n", FILE_APPEND);
    }

    header("location:admin.php");
    exit;
}

if ($action == 'admin_del_user' && $_SERVER["REQUEST_METHOD"] == "POST") {
    checkAdminRole();
    $id = (int)test_input($_POST["delete_id"]);

    $self_stmt = $pdo->prepare("SELECT id FROM user WHERE username=:u");
    $self_stmt->execute([':u' => $_SESSION['username']]);
    $self_id = $self_stmt->fetchColumn();

    $chk_admin = $pdo->prepare("SELECT id FROM user WHERE id=:id AND role='admin'");
    $chk_admin->execute([':id' => $id]);

    if ($id == $self_id || $chk_admin->fetch()) {
        echo "<script>alert('不能删除自己或超级管理员');location.href='admin.php'</script>";
        exit;
    }

    $del = $pdo->prepare("DELETE FROM user WHERE id=:id");
    $del->execute([':id' => $id]);

    file_put_contents("admin_log.txt", date('Y-m-d H:i:s') . " 管理员删除用户ID{$id}\r\n", FILE_APPEND);

    header("location:admin.php");
    exit;
}
?>