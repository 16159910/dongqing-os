<?php
namespace app\common\model;

use think\Model;

/** 软件下载：每个软件一个介绍页，下载方式存在 files（JSON） */
class Software extends Model
{
    protected $name = 'software';
    protected $autoWriteTimestamp = 'datetime';
    // 下载方式以 JSON 存储，读写时自动转成数组
    protected $type = ['files' => 'array'];
}
