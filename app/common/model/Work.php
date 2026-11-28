<?php
namespace app\common\model;

use think\Model;

/** 作品案例：按分组在浏览器窗口里分标签页显示 */
class Work extends Model
{
    protected $name = 'work';
    protected $autoWriteTimestamp = 'datetime';
}
