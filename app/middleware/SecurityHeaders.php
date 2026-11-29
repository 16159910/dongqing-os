<?php
namespace app\middleware;

use think\Request;
use think\Response;

/**
 * 通用安全响应头：
 *   X-Frame-Options       只允许本站页面嵌套本站，防点击劫持
 *   X-Content-Type-Options 禁止浏览器猜类型（上传的文件不会被当成网页执行）
 *   Referrer-Policy       跳到外站时不带完整网址
 *   Permissions-Policy    麦克风、摄像头、定位一律不用
 */
class SecurityHeaders
{
    public function handle(Request $request, \Closure $next): Response
    {
        $response = $next($request);
        // 在这里就把模板渲染出来：框架默认到最后发送时才渲染，那时出错只能输出一个空白的 200；
        // 提前渲染的话出错会走正常的错误处理，返回 500 错误页并记日志（渲染结果会被缓存，不会渲染两遍）
        $response->getContent();
        // 同一个网址，电脑 / 手机 / 爬虫看到的页面不同，告诉 CDN 和浏览器缓存按这两项区分
        if (str_contains((string) $response->getHeader('Content-Type'), 'text/html')) {
            $response->header(['Vary' => 'User-Agent, Cookie']);
        }
        return $response->header([
            'X-Frame-Options'        => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'Permissions-Policy'     => 'microphone=(), camera=(), geolocation=()',
        ]);
    }
}
