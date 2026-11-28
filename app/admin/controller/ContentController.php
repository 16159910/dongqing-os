<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\common\service\DataVersionService;
use app\common\service\LogService;
use app\common\service\UploadService;

/**
 * 桌面内容管理页的公共控制器：列表 / 保存 / 删除 / 上传图片。
 * 子类声明 Service、模块名、菜单和模板即可。
 */
abstract class ContentController extends BaseAdmin
{
    abstract protected function service(): ContentService;

    /** [模块名, 图标, 菜单 key] */
    abstract protected function meta(): array;

    /** 模板里额外需要的数据 */
    protected function extraVars(): array
    {
        return [];
    }

    public function index(): \think\Response
    {
        [$title, $icon, $menu] = $this->meta();
        $this->setPageConfig($title, $icon, $menu);
        return $this->view($menu . '/index', $this->extraVars());
    }

    public function list(): \think\Response
    {
        return $this->success(['list' => $this->service()->all(input('get.'))]);
    }

    public function save(): \think\Response
    {
        $input = input('post.');
        try {
            [, $label] = $this->service()->save($input);
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage());
        }
        DataVersionService::touch();
        $isNew = empty($input['id']);
        LogService::record($this->meta()[0], $isNew ? '新增' : '编辑', ($isNew ? '新增了：' : '编辑了：') . $label);
        return $this->success();
    }

    public function delete(): \think\Response
    {
        $id      = (int) input('post.id');
        $service = $this->service();
        $item    = $service->find($id);
        $service->delete($id);
        DataVersionService::touch();
        LogService::record($this->meta()[0], '删除', '删除了：' . ($item['title'] ?? $item['name'] ?? $id));
        return $this->success();
    }

    public function upload(): \think\Response
    {
        try {
            return $this->success(['url' => UploadService::image(request()->file('file'))]);
        } catch (\Throwable $e) {
            return $this->error($e instanceof \RuntimeException ? $e->getMessage() : '上传失败：' . $e->getMessage());
        }
    }
}
