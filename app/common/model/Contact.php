<?php
namespace app\common\model;

use think\Model;

/** 通讯录名片 */
class Contact extends Model
{
    protected $name = 'contact';
    protected $autoWriteTimestamp = 'datetime';
}
