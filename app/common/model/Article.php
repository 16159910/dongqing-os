<?php
namespace app\common\model;

use think\Model;

/** 文章：每篇一个独立页面，Markdown 写作 */
class Article extends Model
{
    protected $name = 'article';
    protected $autoWriteTimestamp = 'datetime';
}
