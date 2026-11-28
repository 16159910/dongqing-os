<?php
namespace app\admin\service;

use app\common\model\Contact;

class ContactService extends ContentService
{
    protected function modelClass(): string
    {
        return Contact::class;
    }

    protected function titleField(): string
    {
        return 'name';
    }

    protected function fields(): array
    {
        return [
            'name'     => ['text', 30, true, '名字'],
            'role'     => ['text', 60, false, '身份'],
            'avatar'   => ['image', 255, false, '头像'],
            'bio'      => ['text', 500, false, '简介'],
            'location' => ['text', 60, false, '坐标'],
            'phone'    => ['text', 30, false, '电话'],
            'email'    => ['text', 100, false, '邮箱'],
            'sort'     => ['int', 0, false, '排序'],
            'status'   => ['switch', 0, false, '状态'],
        ];
    }
}
