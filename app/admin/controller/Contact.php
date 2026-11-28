<?php
namespace app\admin\controller;

use app\admin\service\ContentService;
use app\admin\service\ContactService;

/** 通讯录名片 */
class Contact extends ContentController
{
    protected function service(): ContentService
    {
        return new ContactService();
    }

    protected function meta(): array
    {
        return ['通讯录名片', 'fa-solid fa-address-card', 'contact'];
    }
}
