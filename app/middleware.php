<?php
// 全局中间件定义文件
// 会话、CSRF 只有后台用得到，放在 app/admin/middleware.php，前台访问不建会话、不发 Cookie
return [
    // 安全响应头
    \app\middleware\SecurityHeaders::class,
];
