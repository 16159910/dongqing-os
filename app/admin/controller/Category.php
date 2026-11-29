<?php
namespace app\admin\controller;

use app\common\service\CategoryService;
use app\common\service\DataVersionService;
use app\common\service\LogService;

/** 分类管理弹窗：网址分类、访达标签、作品分组 */
class Category extends BaseAdmin
{
    public function list(): \think\Response
    {
        try {
            return $this->success(CategoryService::list((string) input('get.scope')));
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage());
        }
    }

    public function save(): \think\Response
    {
        $scope = (string) input('post.scope');
        try {
            [$label] = CategoryService::scope($scope);
            [$added, $renamed, $removed] = CategoryService::save($scope, (array) input('post.items/a', []));
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage());
        }
        DataVersionService::touch();
        $desc = array_filter([
            $added ? "新增 {$added} 个" : '',
            $renamed ? "改名 {$renamed} 个" : '',
            $removed ? '删除：' . implode('、', $removed) : '',
        ]);
        LogService::record($label, '编辑', '调整了' . $label . ($desc ? '（' . implode('，', $desc) . '）' : '顺序'));
        return $this->success(CategoryService::list($scope));
    }
}
