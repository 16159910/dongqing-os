<?php
namespace app\home\controller;

use app\home\service\SearchService;

/** 站内搜索：/search?q= 关键词搜索（终端里直接输入问题时调用） */
class Search
{
    public function index(): \think\Response
    {
        $r = (new SearchService())->search((string) input('get.q', ''));
        return json(['code' => 0, 'msg' => 'ok', 'data' => $r]);
    }
}
