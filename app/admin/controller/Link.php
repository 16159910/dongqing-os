<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\admin\service\LinkService;

/** Dock链接 */
class Link extends ContentController
{
    protected function service(): ContentService
    {
        return new LinkService();
    }

    protected function meta(): array
    {
        return ['Dock链接', 'fa-solid fa-link', 'link'];
    }

    protected function extraVars(): array
    {
        return ['icons' => LinkService::ICONS];
    }
}
