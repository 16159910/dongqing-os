<?php
use think\facade\Route;

// 首页：电脑 macOS 桌面版 / 手机 iOS 版自适应
Route::get('/', 'Index/index')->name('home');
// 桌面数据包（带版本号，可长期缓存）
Route::get('os-data', 'Index/data')->name('os.data');
// 站内搜索（终端里直接输入问题）
Route::get('/search', 'Search/index')->name('search');
// 访问统计上报
Route::get('/t', 'Index/track')->name('track');

// 文章：详情（短网址或 ID）要写在列表前面，否则 /article 会按前缀把详情页也匹配走
Route::get('/article/<key>', 'Article/show')->pattern(['key' => '[a-z0-9-]+'])->name('article.show');
Route::get('/article', 'Article/index')->name('article.index');

// 软件下载：详情 / 下载 要写在列表前面（路由默认按前缀匹配）
Route::get('/software/<key>/download/<n>', 'Software/download')->pattern(['key' => '[a-z0-9-]+', 'n' => '\d+'])->name('software.download');
Route::get('/software/<key>', 'Software/show')->pattern(['key' => '[a-z0-9-]+'])->name('software.show');
Route::get('/software', 'Software/index')->name('software.index');

// 网址导航：介绍页 / 跳转
Route::get('/nav/<key>', 'Nav/show')->pattern(['key' => '[a-z0-9-]+'])->name('nav.show');
Route::get('/nav', 'Nav/index')->name('nav.index');
Route::get('/go/<id>', 'Nav/go')->pattern(['id' => '\d+'])->name('nav.go');

// 搜索引擎与订阅
Route::get('sitemap', 'Seo/sitemap')->ext('xml')->name('sitemap');
Route::get('robots', 'Seo/robots')->ext('txt')->name('robots');
Route::get('feed', 'Seo/feed')->ext('xml')->name('feed');
Route::get('llms', 'Seo/llms')->ext('txt')->name('llms');
