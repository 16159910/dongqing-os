<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\common\service\CategoryService;
use app\admin\service\DocService;

/** 访达文档 */
class Doc extends ContentController
{
    protected function service(): ContentService
    {
        return new DocService();
    }

    protected function meta(): array
    {
        return ['访达文档', 'fa-solid fa-folder-open', 'doc'];
    }

    protected function extraVars(): array
    {
        return ['tags' => CategoryService::names('doc')];
    }
}
