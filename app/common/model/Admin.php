<?php
namespace app\common\model;

use think\Model;

class Admin extends Model
{
    protected $name = 'admin';
    protected $autoWriteTimestamp = 'datetime';
    protected $hidden = ['password'];
}
