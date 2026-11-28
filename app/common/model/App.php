<?php
namespace app\common\model;

use think\Model;

/** 桌面应用：后台自建，跳转链接 / 窗口打开网址 / 窗口显示自定义 HTML */
class App extends Model
{
    protected $name = 'app';
    protected $autoWriteTimestamp = 'datetime';
}
