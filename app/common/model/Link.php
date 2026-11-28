<?php
namespace app\common\model;

use think\Model;

/** Dock 社交链接：跳转链接或弹出二维码 */
class Link extends Model
{
    protected $name = 'link';
    protected $autoWriteTimestamp = 'datetime';
}
