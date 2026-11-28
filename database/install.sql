-- 冬青 OS 个人网站 · 建表与初始数据（表前缀 dq_）
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `dq_admin` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nickname` varchar(50) NOT NULL DEFAULT '',
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `status` tinyint NOT NULL DEFAULT 1,
  `last_login_time` int unsigned NOT NULL DEFAULT 0,
  `last_login_ip` varchar(45) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员';

CREATE TABLE IF NOT EXISTS `dq_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int unsigned NOT NULL DEFAULT 0,
  `module` varchar(50) NOT NULL DEFAULT '',
  `action` varchar(50) NOT NULL DEFAULT '',
  `description` varchar(500) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `create_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='操作日志';

CREATE TABLE IF NOT EXISTS `dq_system_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(64) NOT NULL,
  `value` text,
  `type` varchar(16) NOT NULL DEFAULT 'string',
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='网站配置';

CREATE TABLE IF NOT EXISTS `dq_video` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL DEFAULT '',
  `cover` varchar(255) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '',
  `embed` varchar(500) NOT NULL DEFAULT '' COMMENT '站内播放地址，如 B 站 player 链接',
  `platform` varchar(20) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='桌面视频';

CREATE TABLE IF NOT EXISTS `dq_doc` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '',
  `tag` varchar(20) NOT NULL DEFAULT '',
  `source` varchar(20) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='访达文档';

CREATE TABLE IF NOT EXISTS `dq_work` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `grp` varchar(20) NOT NULL DEFAULT '' COMMENT '分组，即浏览器里的标签页',
  `title` varchar(100) NOT NULL DEFAULT '',
  `cover` varchar(255) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '',
  `open_mode` varchar(10) NOT NULL DEFAULT 'window' COMMENT 'window 本站窗口打开 / link 跳转',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='作品案例';

CREATE TABLE IF NOT EXISTS `dq_contact` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL DEFAULT '',
  `role` varchar(60) NOT NULL DEFAULT '',
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `bio` varchar(500) NOT NULL DEFAULT '',
  `location` varchar(60) NOT NULL DEFAULT '',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='通讯录名片';

CREATE TABLE IF NOT EXISTS `dq_link` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL DEFAULT '',
  `tip` varchar(40) NOT NULL DEFAULT '',
  `icon` varchar(20) NOT NULL DEFAULT '' COMMENT '预设图标 key',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '自定义图标，优先于预设',
  `type` varchar(10) NOT NULL DEFAULT 'link' COMMENT 'link 跳转 / qrcode 弹二维码',
  `url` varchar(500) NOT NULL DEFAULT '',
  `qrcode` varchar(255) NOT NULL DEFAULT '',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Dock 社交链接';

-- ===== 初始数据 =====
INSERT IGNORE INTO `dq_admin` (`username`,`password`,`nickname`,`status`,`create_time`,`update_time`) VALUES
('admin','$2y$12$/85RB2HpNxYNOeTpnJ5Y8eKR3f3O8OaUPLdBxPmlryO/aVfuvNyFG','冬青',1,NOW(),NOW());

INSERT IGNORE INTO `dq_system_config` (`key`,`value`,`type`,`create_time`,`update_time`) VALUES
('site_name','冬青 OS','string',NOW(),NOW()),
('owner_name','冬青','string',NOW(),NOW()),
('site_title','冬青的个人网站','string',NOW(),NOW()),
('site_desc','冬青的个人网站：作品、文章与联系方式','string',NOW(),NOW()),
('avatar','','string',NOW(),NOW()),
('wallpaper','','string',NOW(),NOW()),
('lock_button','进入冬青的小站','string',NOW(),NOW()),
('term_user','dongqing','string',NOW(),NOW()),
('term_about','定位      **一个热爱折腾的独立开发者**\n理念      把想法变成能用的东西。\n          少说多做，**持续迭代**。','string',NOW(),NOW()),
('term_stats','独立作品        10+\n写过的文章      50+\n持续更新平台    3 个','string',NOW(),NOW()),
('works_headline','把想法，<em>做成作品</em>','string',NOW(),NOW()),
('icp','','string',NOW(),NOW()),
('auto_open','','string',NOW(),NOW()),
('site_url','','string',NOW(),NOW()),
('share_image','','string',NOW(),NOW()),
('seo_keywords','冬青,个人网站,独立开发,AI 工具','string',NOW(),NOW()),
('owner_role','站长 · 独立开发者','string',NOW(),NOW()),
('owner_bio','这里写一句介绍自己的话，后台「设置 → 基本信息」里可以改。','string',NOW(),NOW()),
('wallpaper_preset','paper','string',NOW(),NOW()),
('wallpaper_light','0','string',NOW(),NOW()),
('wallpaper_m','','string',NOW(),NOW()),
('wallpaper_m_light','0','string',NOW(),NOW()),
('lock_wallpaper_m','','string',NOW(),NOW()),
('win_theme','white','string',NOW(),NOW()),
('win_colors','{"bar":"#f6f6f6","side":"#f0f0f2","bg":"#ffffff","ink":"#1d1d1f","accent":"#0a66d8"}','string',NOW(),NOW()),
('sys_icons','{}','string',NOW(),NOW()),
('sys_apps','{}','string',NOW(),NOW()),
('desk_layout','','string',NOW(),NOW()),
('lock_enable','1','string',NOW(),NOW()),
('lock_enable_mobile','0','string',NOW(),NOW()),
('lock_wallpaper','','string',NOW(),NOW()),
('lock_mask','30','string',NOW(),NOW()),
('lock_clock','bold','string',NOW(),NOW()),
('lock_sign','','string',NOW(),NOW()),
('ctx_mode','custom','string',NOW(),NOW()),
('ctx_items','[{"name":"刷新","type":"reload"},{"name":"全屏","type":"fullscreen"},{"type":"sep"},{"name":"关于我","type":"open","target":"term"},{"name":"文档","type":"open","target":"doc"},{"name":"作品集","type":"open","target":"fx"},{"name":"名片","type":"open","target":"team"}]','string',NOW(),NOW()),
('block_devtools','1','string',NOW(),NOW());

INSERT INTO `dq_video` (`title`,`url`,`embed`,`platform`,`sort`,`status`,`create_time`,`update_time`) VALUES
('示例视频：我的第一支作品','https://www.bilibili.com','','B站',1,1,NOW(),NOW()),
('示例视频：工作流分享','https://www.bilibili.com','','B站',2,1,NOW(),NOW()),
('示例视频：工具开箱','https://www.douyin.com','','抖音',3,1,NOW(),NOW());

INSERT INTO `dq_doc` (`title`,`url`,`tag`,`source`,`sort`,`status`,`create_time`,`update_time`) VALUES
('示例文档：我的效率工具清单','#','工具','飞书',1,1,NOW(),NOW()),
('示例文档：做个人网站的笔记','#','笔记','飞书',2,1,NOW(),NOW());

INSERT INTO `dq_work` (`grp`,`title`,`url`,`sort`,`status`,`create_time`,`update_time`) VALUES
('作品集','示例作品：个人网站','/',1,1,NOW(),NOW()),
('作品集','示例作品：小工具','https://example.com',2,1,NOW(),NOW());

INSERT INTO `dq_contact` (`name`,`role`,`bio`,`location`,`sort`,`status`,`create_time`,`update_time`) VALUES
('冬青','站长 · 独立开发者','这里写一句介绍自己的话，后台「通讯录名片」里可以改。','中国',1,1,NOW(),NOW());

INSERT INTO `dq_link` (`name`,`tip`,`icon`,`type`,`url`,`sort`,`status`,`create_time`,`update_time`) VALUES
('抖音','抖音','douyin','link','https://www.douyin.com',1,1,NOW(),NOW()),
('小红书','小红书','xhs','link','https://www.xiaohongshu.com',2,1,NOW(),NOW()),
('B站','B站','bilibili','link','https://www.bilibili.com',3,1,NOW(),NOW()),
('微信','微信 · 扫码加我','wechat','qrcode','',4,1,NOW(),NOW());
-- 桌面应用：后台自建，三种打开方式（link 跳转 / web 窗口内嵌网址 / html 窗口显示自定义 HTML）
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `dq_app` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL DEFAULT '',
  `icon` varchar(20) NOT NULL DEFAULT '' COMMENT '预设图标 key',
  `image` varchar(255) NOT NULL DEFAULT '' COMMENT '自定义图标，优先于预设',
  `m_name` varchar(20) NOT NULL DEFAULT '' COMMENT '手机上的名称，空=同电脑',
  `m_image` varchar(255) NOT NULL DEFAULT '' COMMENT '手机上的图标，空=同电脑',
  `mode` varchar(10) NOT NULL DEFAULT 'link' COMMENT 'link 跳转 / web 窗口打开网址 / html 窗口显示自定义 HTML',
  `place` varchar(10) NOT NULL DEFAULT 'desktop' COMMENT 'desktop 桌面 / dock / both 都显示',
  `mobile` varchar(10) NOT NULL DEFAULT 'same' COMMENT '手机上：same 同电脑 / open 直接打开网址 / hide 不显示',
  `url` varchar(500) NOT NULL DEFAULT '',
  `html` mediumtext,
  `width` int NOT NULL DEFAULT 0 COMMENT '窗口宽度，0 用默认',
  `height` int NOT NULL DEFAULT 0 COMMENT '窗口高度，0 用默认',
  `page_w` int NOT NULL DEFAULT 0 COMMENT '裁剪：网页按多宽渲染，0 不裁剪',
  `page_h` int NOT NULL DEFAULT 0 COMMENT '裁剪：网页按多高渲染',
  `crop_x` int NOT NULL DEFAULT 0 COMMENT '裁剪：从网页的 x 开始显示',
  `crop_y` int NOT NULL DEFAULT 0 COMMENT '裁剪：从网页的 y 开始显示',
  `win_min` tinyint NOT NULL DEFAULT 1 COMMENT '窗口可最小化',
  `win_max` tinyint NOT NULL DEFAULT 1 COMMENT '窗口可最大化',
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='桌面应用';

INSERT INTO `dq_app` (`name`,`icon`,`mode`,`mobile`,`url`,`html`,`width`,`height`,`page_w`,`page_h`,`crop_x`,`crop_y`,`win_min`,`win_max`,`sort`,`status`,`create_time`,`update_time`) VALUES
('生财有术','scys','web','open','https://scys.com/about?card_code=tcycn57enz','',602,346,1000,700,199,177,0,0,1,1,NOW(),NOW()),
('我的 X','x','link','same','https://x.com/DongQingAsk','',0,0,0,0,0,0,1,1,2,1,NOW(),NOW()),
('哔哩哔哩','bilibili','link','same','https://space.bilibili.com/','',0,0,0,0,0,0,1,1,3,1,NOW(),NOW()),
('交流社群','community','html','same','','<style>
  body { margin: 0; min-height: 100vh; font-family: -apple-system, "PingFang SC", sans-serif; background: linear-gradient(160deg, #f3fbf7, #fdf1ef); color: #1d2a22; }
  .wrap { max-width: 560px; margin: 0 auto; padding: 40px 24px; text-align: center; }
  h1 { font-size: 28px; margin: 0 0 8px; }
  h1 span { color: #d9483b; }
  p { color: #5f6b63; line-height: 1.8; }
  .card { margin-top: 24px; padding: 24px; border-radius: 18px; background: #fff; box-shadow: 0 10px 30px rgba(30, 60, 40, .08); }
  .qr { width: 180px; height: 180px; margin: 0 auto; border-radius: 12px; background: #eef3ef; display: grid; place-items: center; color: #8a958c; font-size: 13px; }
  ul { text-align: left; color: #3d4a41; line-height: 2; padding-left: 20px; }
</style>
<div class="wrap">
  <h1>冬青的<span>交流社群</span></h1>
  <p>一起聊 AI、独立开发和副业，互相帮忙、共同进步。</p>
  <div class="card">
    <div class="qr">在后台「桌面应用」里<br>把这里换成你的群二维码图片</div>
    <ul>
      <li>不定期分享实战经验和工具</li>
      <li>有问题随时在群里问</li>
      <li>拒绝广告，保持干净</li>
    </ul>
  </div>
</div>',720,620,0,0,0,0,1,1,4,1,NOW(),NOW());
-- 文章：每篇一个独立页面 /article/{短网址或ID}
CREATE TABLE IF NOT EXISTS `dq_article` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL DEFAULT '',
  `slug` varchar(80) NOT NULL DEFAULT '' COMMENT '英文短网址，空则用 ID',
  `summary` varchar(300) NOT NULL DEFAULT '' COMMENT '摘要，也用作搜索引擎描述',
  `cover` varchar(255) NOT NULL DEFAULT '',
  `content` mediumtext COMMENT 'Markdown',
  `views` int unsigned NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `to_doc` tinyint NOT NULL DEFAULT 0 COMMENT '同步到访达文档',
  `doc_tag` varchar(20) NOT NULL DEFAULT '' COMMENT '访达里的标签',
  `publish_time` datetime DEFAULT NULL,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_slug` (`slug`),
  KEY `idx_publish` (`status`, `publish_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='文章';

INSERT INTO `dq_article` (`title`,`slug`,`summary`,`content`,`status`,`publish_time`,`create_time`,`update_time`) VALUES
('你好，这是冬青 OS 的第一篇文章','hello-world','这是一篇示例文章，介绍这个网站是怎么来的、以后会写些什么。后台「文章管理」里可以修改或删除。',
'这是一篇**示例文章**，用来展示文章页的排版效果。你可以在后台「文章管理」里修改或删除它。\n\n## 为什么做这个网站\n\n想有一个属于自己的地方，放作品、写文章、认识朋友。\n\n> 把想法变成能用的东西。\n\n## 以后会写什么\n\n- 做产品、做工具的过程记录\n- 好用的 AI 工具和工作流\n- 一些副业和独立开发的思考\n\n### 代码示例\n\n```js\nconsole.log(\'Hello, 冬青 OS\');\n```\n\n欢迎常来看看。',
1,NOW(),NOW(),NOW());
-- 访问统计：按天累计，kind 区分类别
--   page  item=home / article        页面浏览
--   src   item=wechat/bilibili/...   访客来源（每次进站记一次）
--   dev   item=mac / ios             设备
--   art   item=文章ID                 文章阅读
--   click item=app:3 / link:2 / ...  点击
CREATE TABLE IF NOT EXISTS `dq_stat` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `day` date NOT NULL,
  `kind` varchar(10) NOT NULL DEFAULT '',
  `item` varchar(40) NOT NULL DEFAULT '',
  `pv` int unsigned NOT NULL DEFAULT 0 COMMENT '次数',
  `uv` int unsigned NOT NULL DEFAULT 0 COMMENT '人数（同一访客当天只算一次）',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_day_kind_item` (`day`, `kind`, `item`),
  KEY `idx_kind_day` (`kind`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='访问统计';

-- 软件下载：每个软件一个介绍页 /software/{短网址}；下载方式存在 files（JSON 数组）里
CREATE TABLE IF NOT EXISTS `dq_software` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `slug` varchar(80) NOT NULL DEFAULT '' COMMENT '英文短网址，空则用 ID',
  `icon` varchar(255) NOT NULL DEFAULT '',
  `summary` varchar(300) NOT NULL DEFAULT '',
  `content` mediumtext COMMENT '介绍，Markdown',
  `version` varchar(30) NOT NULL DEFAULT '',
  `platforms` varchar(60) NOT NULL DEFAULT '' COMMENT '逗号分隔：mac,win,linux,android,ios,web',
  `source_url` varchar(500) NOT NULL DEFAULT '' COMMENT '开源地址',
  `files` text COMMENT '下载方式 JSON：[{label,type:file|link,url,size,code}]',
  `downloads` int unsigned NOT NULL DEFAULT 0,
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='软件下载';

-- 网址导航：每个网址一个介绍页 /nav/{短网址}，再从介绍页跳转（利于收录）
CREATE TABLE IF NOT EXISTS `dq_nav` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `slug` varchar(80) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '',
  `type` varchar(10) NOT NULL DEFAULT 'link' COMMENT 'link 网址 / qrcode 二维码（小程序等）',
  `qrcode` varchar(255) NOT NULL DEFAULT '' COMMENT '二维码图片',
  `icon` varchar(255) NOT NULL DEFAULT '',
  `category` varchar(20) NOT NULL DEFAULT '',
  `summary` varchar(300) NOT NULL DEFAULT '',
  `content` mediumtext COMMENT '详细介绍，Markdown，可不填',
  `clicks` int unsigned NOT NULL DEFAULT 0,
  `sort` int NOT NULL DEFAULT 0,
  `status` tinyint NOT NULL DEFAULT 1,
  `create_time` datetime DEFAULT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='网址导航';

INSERT INTO `dq_nav` (`name`,`slug`,`url`,`category`,`summary`,`content`,`sort`,`status`,`create_time`,`update_time`) VALUES
('X 榜单','xbangdan','https://www.xbangdan.com','工具','X（推特）中文博主榜单，按领域找值得关注的人。','X 榜单整理了 X（推特）上的中文博主，按领域、粉丝数排行，适合用来发现值得关注的账号。',1,1,NOW(),NOW());

