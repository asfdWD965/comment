<?php
require_once 'core.php';
initSessionSafe();
checkUserLogin();
$login_user = $_SESSION['username'];
$user_role = $_SESSION['role'];
$x = $_SESSION['comment_msg'] ?? '';
unset($_SESSION['comment_msg']);
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$msg_pagination = getPaginatedData($pdo, 'messages', 'id DESC', $page);
$total_page = $msg_pagination['total_page'];
$msg_list = $msg_pagination['data'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>留言板</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .tab-content {
            display: none;
        }
        /* 只在本页面隐藏提示消息，不影响其他页面 */
        .msg {
            display: none !important;
        }
    </style>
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
        <button class="menu-item" data-tab="publishMsg">发布留言</button>
        <button class="menu-item" data-tab="allMsg">全部留言</button>
        <?php if($user_role === 'admin'): ?>
            <button class="menu-item" onclick="location.href='admin.php'">管理员后台</button>
        <?php endif; ?>
    </div>

    <div class="main-content">
        <div class="content-card">
            <h2>留言板</h2>
            <?php if(!empty($x)): ?>
                <p class="msg"><?php xssOut($x); ?></p>
            <?php endif; ?>
            <hr>

            <div id="publishMsg" class="tab-content">
                <h3>发布新留言</h3>
                <form method="post" action="core.php?action=msg_add" enctype="multipart/form-data">
                    <input name="username" value="<?php xssOut($login_user); ?>" readonly>
                    <textarea name="content" placeholder="请输入留言内容"></textarea>
                    <input type="file" name="upfile">
                    <button type="submit" class="btn-submit">提交留言</button>
                </form>
            </div>

            <div id="allMsg" class="tab-content">
                <h3>全部留言</h3>
                <?php foreach($msg_list as $row): ?>
                    <div class="msg-item">
                        <div class="msg-user"><?php xssOut($row['username']); ?></div>
                        <div class="msg-text"><?php xssOut($row['content']); ?></div>
                        <?php if(!empty($row['image_path'])): ?>
                            <img src="<?php xssOut($row['image_path']); ?>" class="msg-img">
                        <?php endif; ?>
                        <div class="msg-footer">
                            <div class="msg-btns">
                                <button class="comment-btn btn-reply" onclick="toggleReplyInput(<?=$row['id']?>)">回复</button>
                                <!-- ====================== 修改1：留言删除按钮权限控制 ====================== -->
                                <?php if($user_role === 'admin' || $login_user === $row['username']): ?>
                                    <a href="core.php?action=del_msg&id=<?php xssOut($row['id']); ?>&from=comment" class="comment-btn btn-delete" onclick="return confirm('确定删除该留言？')">删除</a>
                                <?php endif; ?>
                            </div>
                            <div class="msg-time"><?php xssOut($row['create_time']); ?></div>
                        </div>
                        <div id="replyInput_<?=$row['id']?>" class="reply-input-wrap">
                            <form method="post" action="core.php?action=reply_add">
                                <input type="hidden" name="msg_id" value="<?php xssOut($row['id']); ?>">
                                <textarea name="reply_content" placeholder="写下你的回复"></textarea>
                                <button type="submit" class="btn-submit">提交回复</button>
                            </form>
                        </div>
                        <div class="reply-box">
                            <?php
                            $reply_stmt = $pdo->prepare("SELECT * FROM message_reply WHERE msg_id=:mid ORDER BY reply_time ASC");
                            $reply_stmt->execute([':mid'=>$row['id']]);
                            $replies = $reply_stmt->fetchAll(PDO::FETCH_ASSOC);
                            if(empty($replies)){
                                echo '<p style="font-size:13px; color:#999;">暂无回复</p>';
                            }else{
                                foreach($replies as $r):
                                    ?>
                                    <div class="reply-item">
                                        <?php xssOut($r['reply_username']); ?>：<?php xssOut($r['reply_content']); ?>
                                        <!-- ====================== 修改2：回复删除链接权限控制 ====================== -->
                                        <?php if($user_role === 'admin' || $login_user === $r['reply_username']): ?>
                                            <a href="core.php?action=del_reply&reply_id=<?=$r['id']?>&from=comment" class="reply-delete-link" onclick="return confirm('确定删除该回复？')">删除</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; } ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div style="text-align:center; margin-top:20px;">
                    <?=renderPagination($page,$total_page,'comment.php?page=')?>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // ==================== 页面加载完成初始化 ====================
    // DOM加载完毕后执行，确保页面元素已渲染完成
    document.addEventListener('DOMContentLoaded', () => {
        // 获取URL地址栏中的参数
        const url = new URLSearchParams(window.location.search);
        // 默认显示【发布留言】标签页
        let tab = 'publishMsg';

        // 从本地存储读取上一次操作后保留的标签页（提交/删除后保持当前页）
        const lastTab = localStorage.getItem('comment_last_tab');
        if (lastTab) {
            // 使用记录的标签页
            tab = lastTab;
            // 读取后立即清除，避免重复生效
            localStorage.removeItem('comment_last_tab');
        }
        // 如果URL包含分页参数，自动切换到【全部留言】标签
        else if (url.has('page')) tab = 'allMsg';

        // 显示对应标签内容
        showTab(tab);
        // 页面加载后自动回到顶部
        window.scrollTo(0, 0);
    });

    // ==================== 左侧菜单点击切换标签 ====================
    // 为所有带 data-tab 属性的菜单按钮绑定点击事件
    document.querySelectorAll('.menu-item[data-tab]').forEach(btn => {
        btn.onclick = () => {
            // 获取当前按钮对应的标签ID
            const tab = btn.dataset.tab;
            if (tab) showTab(tab);
            // 点击菜单后回到顶部
            window.scrollTo(0, 0);
        };
    });

    // ==================== 标签页显示/隐藏核心函数 ====================
    /**
     * 显示指定ID的标签内容，隐藏其他所有标签
     * @param {string} tabId - 要显示的标签元素ID
     */
    function showTab(tabId) {
        // 隐藏所有标签内容
        document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
        // 显示目标标签内容
        document.getElementById(tabId).style.display = 'block';

        // 清空所有菜单的高亮样式
        document.querySelectorAll('.menu-item').forEach(b => b.classList.remove('active'));
        // 为当前选中的菜单添加高亮样式
        document.querySelector(`[data-tab="${tabId}"]`)?.classList.add('active');
    }

    // ==================== 表单提交前保存当前标签 ====================
    // 监听全局表单提交事件
    document.addEventListener('submit', (e) => {
        // 只处理提交到 core.php 的操作表单
        if (e.target.action.includes('core.php')) {
            // 获取当前激活的菜单
            const activeTab = document.querySelector('.menu-item.active');
            if (activeTab && activeTab.dataset.tab) {
                // 将当前标签ID存入本地存储
                localStorage.setItem('comment_last_tab', activeTab.dataset.tab);
            }
        }
    });

    // ==================== 删除操作前保存当前标签 ====================
    // 监听全局点击事件，处理删除按钮逻辑
    document.addEventListener('click', (e) => {
        // 匹配留言删除按钮（A标签）
        if (e.target.classList.contains('btn-delete') && e.target.tagName === 'A') {
            const activeTab = document.querySelector('.menu-item.active');
            if (activeTab && activeTab.dataset.tab) {
                localStorage.setItem('comment_last_tab', activeTab.dataset.tab);
            }
        }
        // 匹配回复删除链接
        if (e.target.classList.contains('reply-delete-link')) {
            const activeTab = document.querySelector('.menu-item.active');
            if (activeTab && activeTab.dataset.tab) {
                localStorage.setItem('comment_last_tab', activeTab.dataset.tab);
            }
        }
    });

    // ==================== 回复输入框显示/隐藏切换 ====================
    /**
     * 切换指定留言ID的回复输入框显示状态
     * @param {number} id - 留言ID
     */
    function toggleReplyInput(id) {
        // 获取对应留言的回复输入框元素
        let el = document.getElementById('replyInput_' + id);
        // 切换显示/隐藏：当前显示则隐藏，当前隐藏则显示
        el.style.display = el.style.display === 'block' ? 'none' : 'block';
    }

    // ==================== 操作提示弹窗 ====================
    // 后台有提示信息 且 不是“回复成功”时，弹出alert（避免回复频繁弹窗）
    <?php if(!empty($x) && strpos($x, '回复成功') === false): ?>
    alert("<?php xssOut($x); ?>");
    <?php endif; ?>
</script>
</body>
</html>