<?php
namespace app\common\model;

use think\Model;

/** 桌面视频：桌面上的视频图标，双击预览或跳转 */
class Video extends Model
{
    protected $name = 'video';
    protected $autoWriteTimestamp = 'datetime';
}
