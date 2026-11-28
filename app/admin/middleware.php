<?php
// 后台中间件
return [
    // 会话 Cookie 有效期（保持登录 7 天 / 关浏览器即失效），必须在 SessionInit 之前
    \app\middleware\SessionLifetime::class,
    // Session初始化
    \think\middleware\SessionInit::class,
    // CSRF 校验（依赖 Session，必须在 SessionInit 之后）
    \app\middleware\CsrfCheck::class,
];
