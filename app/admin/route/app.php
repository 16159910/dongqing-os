<?php
use think\facade\Route;

// 登录
Route::get('/login', 'Login/index')->name('admin.login');
Route::post('/login', 'Login/doLogin');
Route::get('/logout', 'Login/logout')->name('admin.logout');
Route::post('/password', 'Login/changePassword');

// 仪表板
Route::get('/', 'Index/index')->name('admin.index');

// 桌面内容：应用 / 视频 / 文档 / 作品 / 名片 / Dock 链接，路由结构一致
foreach (['article' => 'Article', 'software' => 'Software', 'nav' => 'Nav', 'app' => 'App', 'video' => 'Video', 'doc' => 'Doc', 'work' => 'Work', 'contact' => 'Contact', 'link' => 'Link'] as $path => $ctrl) {
    Route::group('/' . $path, function () use ($ctrl) {
        Route::get('/', $ctrl . '/index');
        Route::get('/list', $ctrl . '/list');
        Route::post('/save', $ctrl . '/save');
        Route::post('/delete', $ctrl . '/delete');
        Route::post('/upload', $ctrl . '/upload');
    });
}

// 文章额外接口：取正文、预览
Route::get('/article/detail', 'Article/detail');
Route::post('/article/preview', 'Article/preview');

// 软件额外接口：取详情、预览、上传安装包
Route::get('/software/detail', 'Software/detail');
Route::post('/software/preview', 'Software/preview');
Route::post('/software/package', 'Software/uploadPackage');
Route::get('/nav/detail', 'Nav/detail');

// 应用额外接口：上传 HTML 文件包
Route::post('/app/bundle', 'App/uploadBundle');

// 分类管理弹窗（网址分类 / 访达标签 / 作品分组）
Route::get('/category/list', 'Category/list');
Route::post('/category/save', 'Category/save');

// 访问统计
Route::get('/stat/data', 'Stat/data');
Route::get('/stat', 'Stat/index');

// 桌面布局：电脑版桌面、Dock 放哪些内容
Route::get('/desk', 'Desk/index');
Route::post('/desk', 'Desk/save');

// 网站配置
Route::group('/config', function () {
    Route::get('/site', 'Config/site')->name('admin.config');
    Route::get('/<section>', 'Config/site')->pattern(['section' => 'basic|look|apps|lock|seo|protect']);
    Route::post('/site', 'Config/saveSite');
    Route::post('/upload', 'Config/upload');
});
