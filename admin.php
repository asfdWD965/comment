<?php
require_once 'core.php';
initSessionSafe();
checkAdminRole();
$login_user = test_input($_SESSION['username']);
$login_role = $_SESSION['role'];

$avatar_stmt = $pdo->prepare("SELECT avatar FROM user WHERE username=:u");
$avatar_stmt->execute([':u' => $login_user]);
$admin_avatar = $avatar_stmt->fetchColumn();
$display_avatar = !empty($admin_avatar) ? $admin_avatar : 'default_avatar.png';

$user_page = isset($_GET['user_page']) ? max(1,(int)$_GET['user_page']) : 1;
$msg_page = isset($_GET['msg_page']) ? max(1,(int)$_GET['msg_page']) : 1;
$reply_page = isset($_GET['reply_page']) ? max(1,(int)$_GET['reply_page']) : 1;

$user_pagination = getPaginatedData($pdo, 'user', 'id ASC', $user_page);
$user_total_page = $user_pagination['total_page'];
$user_list = $user_pagination['data'];

$msg_pagination = getPaginatedData($pdo, 'messages', 'id DESC', $msg_page);
$msg_total_page = $msg_pagination['total_page'];
$msg_list = $msg_pagination['data'];

$reply_pagination = getPaginatedData($pdo, 'message_reply', 'id DESC', $reply_page);
$reply_total_page = $reply_pagination['total_page'];
$reply_list = $reply_pagination['data'];

$msg = $_SESSION['admin_msg'] ?? '';
unset($_SESSION['admin_msg']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>管理员后台</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="top-header">
    <div class="user-info">
        当前用户：<?php xssOut($login_user); ?>
        <a href="edit_pwd.php">修改密码</a>
        <a href="core.php?action=logout">退出登录</a>
    </div>
</div>

<div class="layout-wrap">
    <div class="left-sidebar">
        <div class="sidebar-admin-info">
            <img src="<?php xssOut($display_avatar); ?>" class="sidebar-admin-avatar" alt="管理员头像">
            <p class="sidebar-admin-name"><?php xssOut($login_user); ?></p>
            <p class="sidebar-admin-role">超级管理员</p>
        </div>

        <button class="menu-item" data-tab="userManage">用户管理</button>
        <button class="menu-item" data-tab="msgManage">留言管理</button>
        <button class="menu-item" data-tab="replyManage">回复管理</button>
        <button class="menu-item" data-tab="addUser">新增用户</button>
        <button class="menu-item" data-tab="uploadAvatar">上传头像</button>
        <button class="menu-item" data-tab="systemLog">操作日志</button>
        <a href="comment.php" class="menu-item">返回留言板</a>
    </div>

    <div class="main-content">
        <div class="content-card">
            <h2>管理员后台</h2>
            <hr>

            <div id="userManage" class="tab-content">
                <h3>用户管理列表</h3>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>用户名</th>
                        <th>邮箱</th>
                        <th class="text-center">权限</th>
                        <th class="text-center">创建时间</th>
                        <th class="text-center">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($user_list as $row): ?>
                        <tr>
                            <td><?php xssOut($row['username']); ?></td>
                            <td><?php xssOut($row['email'] ?? '无'); ?></td>
                            <td class="text-center">
                                <span class="role-badge <?=$row['role']=='admin' ? 'role-admin' : 'role-user'?>">
                                    <?=$row['role']=='admin' ? '管理员' : '普通用户'?>
                                </span>
                            </td>
                            <td class="text-center text-small"><?php xssOut($row['create_time']); ?></td>
                            <td class="text-center">
                                <?php if($row['role'] == 'user'): ?>
                                    <form style="display:inline" method="post" action="core.php?action=admin_edit_role">
                                        <input type="hidden" name="edit_role_id" value="<?=$row['id']?>">
                                        <input type="hidden" name="new_role" value="admin">
                                        <button type="submit" class="admin-btn btn-upgrade" onclick="return confirm('确定将该用户升级为管理员？')">升级为管理员</button>
                                    </form>
                                <?php endif; ?>
                                <form style="display:inline" method="post" action="core.php?action=admin_del_user">
                                    <input type="hidden" name="delete_id" value="<?=$row['id']?>">
                                    <button type="submit" class="admin-btn btn-delete" onclick="return confirm('确定删除该用户？')">删除用户</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?=renderPagination($user_page,$user_total_page,'admin.php?user_page=')?>
            </div>

            <div id="msgManage" class="tab-content">
                <h3>留言管理列表</h3>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>发布用户</th>
                        <th>留言内容</th>
                        <th class="text-center">是否有图片</th>
                        <th class="text-center">发布时间</th>
                        <th class="text-center">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($msg_list as $row): ?>
                        <tr>
                            <td><?php xssOut($row['username']); ?></td>
                            <td class="content-cell" title="<?php xssOut($row['content']); ?>">
                                <?php xssOut($row['content']); ?>
                            </td>
                            <td class="text-center">
                                <?php if(!empty($row['image_path'])): ?>
                                    <span class="has-image">有图片</span>
                                <?php else: ?>
                                    <span class="no-image">无图片</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-small"><?php xssOut($row['create_time']); ?></td>
                            <td class="text-center">
                                <a href="core.php?action=del_msg&id=<?=$row['id']?>&from=admin" class="admin-btn btn-delete" onclick="return confirm('确定删除该留言？')">删除留言</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?=renderPagination($msg_page,$msg_total_page,'admin.php?msg_page=')?>
            </div>

            <div id="replyManage" class="tab-content">
                <h3>回复管理列表</h3>
                <table class="admin-table">
                    <thead>
                    <tr>
                        <th>回复用户</th>
                        <th>回复内容</th>
                        <th class="text-center">关联留言ID</th>
                        <th class="text-center">回复时间</th>
                        <th class="text-center">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($reply_list as $ar): ?>
                        <tr>
                            <td><?php xssOut($ar['reply_username']); ?></td>
                            <td class="content-cell" title="<?php xssOut($ar['reply_content']); ?>">
                                <?php xssOut($ar['reply_content']); ?>
                            </td>
                            <td class="text-center"><?php xssOut($ar['msg_id']); ?></td>
                            <td class="text-center text-small"><?php xssOut($ar['reply_time']); ?></td>
                            <td class="text-center">
                                <a href="core.php?action=del_reply&reply_id=<?=$ar['id']?>&from=admin" class="admin-btn btn-delete" onclick="return confirm('确定删除该回复？')">删除回复</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?=renderPagination($reply_page,$reply_total_page,'admin.php?reply_page=')?>
            </div>

            <div id="addUser" class="tab-content">
                <h3>新增普通用户</h3>
                <form method="post" action="core.php?action=admin_add_user">
                    <input type="text" name="add_username" placeholder="请输入用户名">
                    <input type="email" name="add_email" placeholder="请输入邮箱">
                    <input type="password" name="add_pwd" placeholder="请输入密码">
                    <input type="password" name="add_pwd_confirm" placeholder="请确认密码">
                    <button type="submit">提交新增</button>
                </form>
            </div>

            <div id="uploadAvatar" class="tab-content">
                <h3>上传管理员头像</h3>
                <form method="post" action="core.php?action=admin_upload_avatar" enctype="multipart/form-data">
                    <input type="file" name="avatar_file" accept="image/jpeg,image/png">
                    <button type="submit">确认上传</button>
                </form>
            </div>

            <div id="systemLog" class="tab-content">
                <h3>系统操作日志</h3>
                <div class="msg-item">
                    <pre style="white-space:pre-wrap; font-size:13px; color:#444; margin:0;">
<?=file_exists("admin_log.txt") ? file_get_contents("admin_log.txt") : "暂无操作日志"?>
                    </pre>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // 页面DOM加载完成后执行初始化逻辑
    document.addEventListener('DOMContentLoaded', () => {
        // 获取URL中的查询参数对象
        const url = new URLSearchParams(window.location.search);
        // 设置默认显示的标签页为用户管理
        let tab = 'userManage';

        // 从本地存储读取上一次操作后保留的标签页
        const lastTab = localStorage.getItem('admin_last_tab');
        if (lastTab) {
            // 使用上一次的标签页
            tab = lastTab;
            // 读取后立即清除，避免重复使用
            localStorage.removeItem('admin_last_tab');
        }
        // 如果没有本地存储记录，则根据URL分页参数判断显示哪个标签
        else if (url.has('user_page')) tab = 'userManage';
        else if (url.has('msg_page')) tab = 'msgManage';
        else if (url.has('reply_page')) tab = 'replyManage';

        // 调用函数显示对应标签面板
        showTab(tab);
        // 页面加载后回到顶部
        window.scrollTo(0,0);
    });

    // 为所有带data-tab属性的左侧菜单按钮绑定点击事件
    document.querySelectorAll('.menu-item[data-tab]').forEach(btn => {
        btn.onclick = () => {
            // 获取当前点击按钮对应的标签ID
            const tab = btn.dataset.tab;
            if (tab) showTab(tab);
            // 点击菜单后页面回到顶部
            window.scrollTo(0,0);
        };
    });

    /**
     * 显示指定ID的标签内容，隐藏其他所有标签
     * @param {string} tabId - 要显示的标签元素ID
     */
    function showTab(tabId) {
        // 隐藏所有标签内容
        document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
        // 显示目标标签内容
        document.getElementById(tabId).style.display = 'block';

        // 移除所有菜单的高亮样式
        document.querySelectorAll('.menu-item').forEach(b => b.classList.remove('active'));
        // 为当前选中的菜单添加高亮样式
        document.querySelector(`[data-tab="${tabId}"]`)?.classList.add('active');
    }

    // 监听所有表单提交事件，提交前保存当前激活的标签页
    document.addEventListener('submit', (e) => {
        // 判断是否为后台操作表单
        if (e.target.action.includes('core.php')) {
            // 获取当前激活的菜单按钮
            const activeTab = document.querySelector('.menu-item.active');
            if (activeTab && activeTab.dataset.tab) {
                // 将当前标签ID存入本地存储
                localStorage.setItem('admin_last_tab', activeTab.dataset.tab);
            }
        }
    });

    // 监听删除链接点击事件，点击前保存当前激活的标签页
    document.addEventListener('click', (e) => {
        // 匹配删除按钮的A标签
        if (e.target.classList.contains('btn-delete') && e.target.tagName === 'A') {
            const activeTab = document.querySelector('.menu-item.active');
            if (activeTab && activeTab.dataset.tab) {
                localStorage.setItem('admin_last_tab', activeTab.dataset.tab);
            }
        }
    });

    // 如果后台返回提示信息，则弹出提示框
    <?php if(!empty($msg)): ?>
    alert("<?php xssOut($msg); ?>");
    <?php endif; ?>
</script>
</body>
</html>