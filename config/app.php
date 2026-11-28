<?php

return [
    'app_namespace'    => '',
    'with_route'       => true,
    'default_app'      => 'home',
    'default_timezone' => 'Asia/Shanghai',

    'app_map'          => [
        'admin' => 'admin',
    ],
    'app_express'      => true,
    'domain_bind'      => [],
    'deny_app_list'    => [],

    'exception_tmpl'   => app()->getThinkPath() . 'tpl/think_exception.tpl',

    'error_message'    => '页面错误！请稍后再试～',
    // 找不到页面时的提示页（关闭调试模式后生效，本地调试时仍显示框架的错误详情）
    'http_exception_template' => [
        404 => root_path() . 'view/404.html',
    ],
    'show_error_msg'   => false,
];
