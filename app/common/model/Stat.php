<?php
namespace app\common\model;

use think\Model;

/** 访问统计（按天累计） */
class Stat extends Model
{
    protected $name = 'stat';
    protected $autoWriteTimestamp = false;
}
