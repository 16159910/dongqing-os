<?php
namespace app\admin\controller;

use app\admin\service\ArticleService;
use app\admin\service\ContentService;
use app\common\service\CategoryService;
use app\common\service\MarkdownService;

/** 文章管理 */
class Article extends ContentController
{
    protected function service(): ContentService
    {
        return new ArticleService();
    }

    protected function meta(): array
    {
        return ['文章管理', 'fa-solid fa-newspaper', 'article'];
    }

    protected function extraVars(): array
    {
        return ['docTags' => CategoryService::names('doc')];
    }

    /** 列表不带正文，编辑时单独取 */
    public function detail(): \think\Response
    {
        return $this->success($this->service()->find((int) input('get.id')));
    }

    /** 编辑时的预览，和前台用同一套渲染 */
    public function preview(): \think\Response
    {
        return $this->success(['html' => MarkdownService::toHtml((string) input('post.content', ''))]);
    }
}
