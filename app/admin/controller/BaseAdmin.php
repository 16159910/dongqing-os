<?php
namespace app\admin\controller;

use app\common\model\Admin;
use app\common\service\SystemConfigService;
use think\App;
use think\exception\HttpResponseException;

class BaseAdmin
{
    protected App $app;
    protected int $adminId = 0;
    protected array $adminInfo = [];

    public function __construct(App $app)
    {
        $this->app = $app;
        $this->initialize();
    }

    protected function initialize(): void
    {
        $this->adminId   = (int) session('admin_id');
        $this->adminInfo = session('admin_info') ?? [];
        // 统一在基类拦截，新增控制器不必再手写 checkLogin；
        // 登录页控制器覆盖 initialize() 跳过这里
        $this->checkLogin();
    }

    protected function checkLogin(): void
    {
        // 管理员被禁用或删除后立即失效
        if ($this->adminId && (int) Admin::where('id', $this->adminId)->value('status') !== 1) {
            session('admin_id', null);
            session('admin_info', null);
            $this->adminId = 0;
        }
        if (!$this->adminId) {
            $request = $this->app->request;
            if ($request->isAjax() || $request->isPost() || str_contains((string) $request->header('accept'), 'json')) {
                throw new HttpResponseException(json(['code' => 401, 'msg' => '登录已失效，请重新登录', 'data' => null]));
            }
            throw new HttpResponseException(redirect('/admin/login'));
        }
    }

    protected function success(mixed $data = null, string $msg = 'ok'): \think\Response
    {
        return json(['code' => 0, 'msg' => $msg, 'data' => $data]);
    }

    protected function error(string $msg = '操作失败', int $code = 1): \think\Response
    {
        return json(['code' => $code, 'msg' => $msg, 'data' => null]);
    }

    protected array $pageConfig = ['pageTitle' => '', 'pageIcon' => '', 'currentMenu' => '', 'breadcrumb' => []];

    /** 设置页面标题、图标、高亮菜单和面包屑 */
    protected function setPageConfig(string $title, string $icon = '', string $menuKey = '', array $breadcrumb = []): void
    {
        $this->pageConfig = ['pageTitle' => $title, 'pageIcon' => $icon, 'currentMenu' => $menuKey, 'breadcrumb' => $breadcrumb];
    }

    protected function view(string $template, array $vars = []): \think\Response
    {
        $vars = array_merge($this->pageConfig, $vars);
        $vars['siteConfig'] = SystemConfigService::getAll();
        $vars['adminInfo']  = $this->adminInfo;
        return view($template, $vars);
    }
}
