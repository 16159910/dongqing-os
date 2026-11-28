<?php
namespace app\middleware;

use think\App;
use think\Request;
use think\Response;

/**
 * 会话 Cookie 的有效期：框架默认把 Cookie 设成和服务端会话一样长（30 天），在别人的电脑上登录很危险。
 *   勾选了「保持登录」（session remember_until，每次使用顺延一年）→ Cookie 到那一刻为止
 *   否则 → 浏览器会话 Cookie，关掉浏览器就失效
 * 必须排在 SessionInit 之前（外层），这样它在 SessionInit 写完 Cookie 之后再覆盖。
 */
class SessionLifetime
{
    public function __construct(protected App $app)
    {
    }

    public function handle(Request $request, \Closure $next): Response
    {
        $response = $next($request);
        $session  = $this->app->session;
        $until    = (int) $session->get('remember_until', 0);
        $this->app->cookie->set($session->getName(), $session->getId(), $until > time() ? $until - time() : 0);
        return $response;
    }
}
