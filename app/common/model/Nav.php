<?php
namespace app\common\model;

use think\Model;

/** 网址导航：每个网址一个介绍页，再从介绍页跳转 */
class Nav extends Model
{
    protected $name = 'nav';
    protected $autoWriteTimestamp = 'datetime';
}
