// 冬青 OS · 手机版：主屏图标 + 全屏 App 页 + 二维码面板
(function () {
  var D = DQ.data, site = DQ.site, esc = DQ.esc;
  var links = D.links || [];
  // 手机上用后台单独设的名称和图标（访达在手机上可以叫「文件」），没设就和电脑一样
  var nm = function (key, def) { return DQ.sysName(key, def, true); };
  var sysApps = site.sysApps || {}, mIcons = {};
  Object.keys(sysApps).forEach(function (k) { if (sysApps[k].m_icon) mIcons[k] = sysApps[k].m_icon; });
  DQIcons.setCustom(Object.assign({}, site.sysIcons, mIcons));

  /* ================= 主屏图标 ================= */
  var grid = document.querySelector('.ios-grid');
  var icon = function (attrs, ic, label, tag) {
    tag = tag || 'button';
    return '<' + tag + ' class="ios-app" ' + attrs + '><span class="ic">' + ic + '</span><span class="lb">' + esc(label) + '</span></' + tag + '>';
  };
  // 应用在手机上可单独设名称、图标；打开方式 open = 不内嵌，点了直接打开网址
  var apps = (D.apps || []).map(function (a) {
    return Object.assign({}, a, { name: a.m_name || a.name, image: a.m_image || a.image });
  });
  var SYS = site.sysList || {};   // 系统应用清单（服务端 SysAppService）：key => [图标, 电脑默认名, 手机默认名]
  var SYS_PAGE = { notes: '/article', store: '/software', nav: '/nav' };   // 这几个打开独立页面，其余打开 App 页
  function byId(list, id) { return (list || []).filter(function (x) { return String(x.id) === String(id); })[0]; }
  // 桌面布局里的 key（sys:term、app:3、link:2、video:5、article:7、doc:6、soft:4、nav:9）→ 手机上的图标
  function cell(key) {
    var p = String(key).split(':'), t = p[0], id = p[1], x;
    if (t === 'sys' && SYS[id]) {
      var label = nm(SYS[id][0], SYS[id][2]), ic = DQ.iconHtml(SYS[id][0]);
      return SYS_PAGE[id] ? icon('href="' + SYS_PAGE[id] + '" data-track="sys:' + id + '"', ic, label, 'a')
        : icon('type="button" data-track="sys:' + id + '" data-act="' + id + '"', ic, label);
    }
    if (t === 'app' && (x = byId(apps, id))) {
      return x.mode === 'link' || (x.mobile === 'open' && x.url)
        ? icon('data-track="app:' + x.id + '" ' + DQ.linkAttrs(x.url), DQ.iconHtml(x.icon, x.image), x.name, 'a')
        : icon('type="button" data-track="app:' + x.id + '" data-act="app' + x.id + '"', DQ.iconHtml(x.icon, x.image), x.name);
    }
    if (t === 'link' && (x = byId(links, id))) {
      return x.type === 'qrcode'
        ? icon('type="button" data-track="link:' + x.id + '" data-qr="' + x.id + '"', DQ.iconHtml(x.icon, x.image), x.name)
        : icon('data-track="link:' + x.id + '" ' + DQ.linkAttrs(x.url), DQ.iconHtml(x.icon, x.image), x.name, 'a');
    }
    if (t === 'video' && (x = byId(D.videos, id))) return icon('data-track="video:' + x.id + '" ' + DQ.linkAttrs(x.url), DQ.iconHtml('videos'), x.title, 'a');
    if (t === 'article' && (x = byId(D.articles, id))) return icon('href="' + esc(x.url) + '"', DQ.iconHtml('notes'), x.title, 'a');
    if (t === 'doc' && (x = byId(D.docs, id))) return icon(DQ.linkAttrs(x.url), DQ.iconHtml('doc'), x.title, 'a');
    if (t === 'soft' && (x = byId(D.software, id))) return icon('href="' + esc(x.url) + '"', DQ.letterIcon(x), x.name, 'a');
    if (t === 'nav' && (x = byId(D.navs, id))) return icon('href="' + esc(x.page) + '"', DQ.letterIcon(x), x.name, 'a');
    return '';
  }
  // 手机主屏、手机 Dock 放什么、什么顺序，都在后台「桌面布局」里定
  var layout = D.layout || {};
  var cells = (layout.mhome || []).map(cell).filter(Boolean);

  /* ================= 主屏分页：像 iPhone 一样左右滑 ================= */
  // 第一页放个人卡片 + 排得下的图标，剩下的按「一屏能放几行 × 几列」往后排；屏幕尺寸变了重新分页
  var home = document.querySelector('.home'), firstPage = document.querySelector('.ios-page'), dots = document.querySelector('.ios-dots');
  function fit(page, g) {
    var cs = getComputedStyle(g), cols = cs.gridTemplateColumns.split(' ').length;
    var cell = g.firstElementChild, gap = parseFloat(cs.rowGap) || 0;
    if (!cell) return cols;
    var room = page.getBoundingClientRect().bottom - parseFloat(getComputedStyle(page).paddingBottom) - g.getBoundingClientRect().top;
    return cols * Math.max(0, Math.floor((room + gap) / (cell.offsetHeight + gap)));
  }
  function paginate() {
    var at = Math.round(home.scrollLeft / (home.clientWidth || 1));
    [].slice.call(home.querySelectorAll('.ios-page.more')).forEach(function (p) { p.remove(); });
    grid.innerHTML = cells.join('');
    var n = fit(firstPage, grid), rest = cells.slice(n);
    grid.innerHTML = cells.slice(0, n).join('');
    var per = 0;
    while (rest.length) {
      var page = document.createElement('section');
      page.className = 'ios-page more';
      page.innerHTML = '<div class="ios-grid">' + (per ? rest.slice(0, per).join('') : rest.join('')) + '</div>';
      home.appendChild(page);
      if (!per) {
        per = Math.max(fit(page, page.firstChild), 1);
        page.firstChild.innerHTML = rest.slice(0, per).join('');
      }
      rest = rest.slice(per);
    }
    var total = home.querySelectorAll('.ios-page').length;
    dots.innerHTML = total > 1 ? new Array(total + 1).join('<i></i>') : '';
    home.scrollLeft = Math.min(at, total - 1) * home.clientWidth;
    markDot();
    if (total > 1) swipeTip();
  }
  // 第一次进来提示一次「左右滑动」，滑过一次或 5 秒后消失，以后不再提示
  var tipShown = false;
  function swipeTip() {
    if (tipShown) return;
    tipShown = true;
    try { if (localStorage.getItem('dq_swipe_tip')) return; } catch (e) {}
    var tip = document.createElement('div');
    tip.className = 'ios-swipe-tip';
    tip.innerHTML = '左右滑动，查看下一屏<i class="fa-solid fa-chevron-right"></i>';
    document.body.appendChild(tip);
    home.classList.add('peek');
    var done = function () {
      home.removeEventListener('scroll', done);
      tip.classList.add('hide');
      home.classList.remove('peek');
      setTimeout(function () { tip.remove(); }, 400);
      try { localStorage.setItem('dq_swipe_tip', '1'); } catch (e) {}
    };
    home.addEventListener('scroll', done, { passive: true });
    setTimeout(done, 5000);
  }
  function markDot() {
    var i = Math.round(home.scrollLeft / (home.clientWidth || 1));
    [].forEach.call(dots.children, function (d, k) { d.classList.toggle('on', k === i); });
  }
  home.addEventListener('scroll', function () { requestAnimationFrame(markDot); }, { passive: true });
  dots.addEventListener('click', function (e) {
    var i = [].indexOf.call(dots.children, e.target);
    if (i >= 0) home.scrollTo({ left: i * home.clientWidth, behavior: 'smooth' });
  });
  // 电脑上预览手机版没法用手指滑：滚轮上下也翻页
  var wheelLock = 0;
  home.addEventListener('wheel', function (e) {
    if (Math.abs(e.deltaY) <= Math.abs(e.deltaX)) return;
    e.preventDefault();
    if (Date.now() - wheelLock < 450) return;
    wheelLock = Date.now();
    home.scrollBy({ left: (e.deltaY > 0 ? 1 : -1) * home.clientWidth, behavior: 'smooth' });
  }, { passive: false });
  var resizeTimer;
  window.addEventListener('resize', function () { clearTimeout(resizeTimer); resizeTimer = setTimeout(paginate, 150); });
  paginate();
  document.querySelector('.ios-dock').innerHTML = (layout.mdock || []).map(cell).join('');

  /* ================= 各 App 页内容 ================= */
  var SCREENS = {
    videos: {
      title: nm('videos', '视频'),
      html: function () {
        var v = D.videos || [];
        if (!v.length) return '<div class="ios-empty">还没有视频</div>';
        return '<div class="v-grid">' + v.map(function (x, i) {
          return '<button class="v-card" type="button" data-track="video:' + x.id + '" data-v="' + i + '"><span class="cov">' + DQ.coverHtml(x.cover, i) +
            '<span class="pl">▶</span>' + (x.platform ? '<span class="plat">' + esc(x.platform) + '</span>' : '') + '</span>' +
            '<span class="nm">' + esc(x.title) + '</span></button>';
        }).join('') + '</div>';
      },
      wire: function (el) {
        el.querySelectorAll('[data-v]').forEach(function (b) {
          b.addEventListener('click', function () { DQ.openQuick(D.videos[b.dataset.v], +b.dataset.v); });
        });
      }
    },
    term: {
      title: nm('term', '关于我'), dark: true,
      html: DQ.termHtml,
      wire: function (el) {
        DQ.wireTerm(el.querySelector('.term-body'), el.querySelector('.ios-scroll'), openScreen, function (type, url, id) {
          // 手机上：文章 / 软件 / 导航直接进对应页面；视频预览；其余新窗口打开
          if (type === 'video') {
            var v = (D.videos || []).filter(function (x) { return x.id === id; })[0];
            if (v) return DQ.openQuick(v, 0);
          }
          if (/^(article|software|nav)$/.test(type)) location.href = url;
          else if (url) window.open(DQ.safeUrl(url), '_blank', 'noopener');
        });
      }
    },
    doc: {
      title: nm('finder', '文档'),
      html: function () {
        var docs = D.docs || [];
        if (!docs.length) return '<div class="ios-empty">还没有文档</div>';
        var tags = docs.reduce(function (t, d) { var k = d.tag || '其他'; if (t.indexOf(k) < 0) t.push(k); return t; }, []);
        return '<div class="chips"><button class="on" type="button" data-tag="">全部</button>' +
          tags.map(function (t) { return '<button type="button" data-tag="' + esc(t) + '">' + esc(t) + '</button>'; }).join('') + '</div>' +
          '<div class="ios-list">' + docs.map(function (d) {
            return '<a class="ios-row" data-track="doc:' + d.id + '" data-tag="' + esc(d.tag || '其他') + '" ' + DQ.linkAttrs(d.url) + '><span class="ri"><i class="fa-solid fa-file-lines"></i></span>' +
              '<span class="rt"><b>' + esc(d.title) + '</b><span>' + esc([d.source, d.tag].filter(Boolean).join(' · ')) + '</span></span><i class="fa-solid fa-chevron-right chev"></i></a>';
          }).join('') + '</div>';
      },
      wire: function (el) {
        el.querySelectorAll('.chips button').forEach(function (b) {
          b.addEventListener('click', function () {
            el.querySelectorAll('.chips button').forEach(function (x) { x.classList.toggle('on', x === b); });
            el.querySelectorAll('.ios-row').forEach(function (r) { r.style.display = !b.dataset.tag || r.dataset.tag === b.dataset.tag ? '' : 'none'; });
          });
        });
      }
    },
    fx: {
      title: nm('works', '作品集'),
      html: function () {
        var works = D.works || [];
        if (!works.length) return '<div class="ios-empty">还没有作品</div>';
        var groups = works.reduce(function (g, w) { if (g.indexOf(w.grp) < 0) g.push(w.grp); return g; }, []);
        return (site.headline ? '<h2 class="w-head">' + site.headline + '</h2>' : '') +
          (groups.length > 1 ? '<div class="chips">' + groups.map(function (g, i) {
            return '<button type="button"' + (i ? '' : ' class="on"') + ' data-grp="' + esc(g) + '">' + esc(g) + '</button>';
          }).join('') + '</div>' : '') +
          works.map(function (w, i) {
            return '<a class="w-card" data-track="work:' + w.id + '" data-grp="' + esc(w.grp) + '" ' + DQ.linkAttrs(w.url) + (groups.length > 1 && w.grp !== groups[0] ? ' style="display:none"' : '') + '>' +
              '<span class="cov">' + DQ.coverHtml(w.cover, i, '<i class="fa-regular fa-image"></i>') + '</span>' +
              '<span class="row"><span class="idx">' + DQ.pad(i + 1) + '</span><span class="nm">' + esc(w.title) + '</span><span class="go">→</span></span></a>';
          }).join('');
      },
      wire: function (el) {
        el.querySelectorAll('.chips button').forEach(function (b) {
          b.addEventListener('click', function () {
            el.querySelectorAll('.chips button').forEach(function (x) { x.classList.toggle('on', x === b); });
            el.querySelectorAll('.w-card').forEach(function (c) { c.style.display = c.dataset.grp === b.dataset.grp ? '' : 'none'; });
          });
        });
      }
    },
    team: {
      title: nm('contacts', '名片'),
      html: function () {
        var cs = D.contacts || [];
        if (!cs.length) return '<div class="ios-empty">还没有名片</div>';
        return cs.map(function (c) {
          var act = function (href, ic, label) {
            return href ? '<a href="' + esc(href) + '"><i class="' + ic + '"></i><small>' + label + '</small></a>'
              : '<span><i class="' + ic + '"></i><small>' + label + '</small></span>';
          };
          var flds = [['简介', c.bio], ['坐标', c.location], ['电话', c.phone], ['邮箱', c.email]].filter(function (f) { return f[1]; });
          return '<div class="c-card">' + DQ.avatarHtml(c.avatar, c.name) + '<h3>' + esc(c.name) + '</h3><p class="role">' + esc(c.role) + '</p>' +
            '<div class="acts">' + act(c.phone ? 'sms:' + c.phone : '', 'fa-solid fa-comment', '信息') + act(c.phone ? 'tel:' + c.phone : '', 'fa-solid fa-phone', '电话') +
            act(c.email ? 'mailto:' + c.email : '', 'fa-solid fa-envelope', '邮件') + '</div>' +
            (flds.length ? '<div class="flds">' + flds.map(function (f) { return '<div class="fld"><small>' + f[0] + '</small>' + esc(f[1]) + '</div>'; }).join('') + '</div>' : '') +
            '</div>';
        }).join('');
      }
    }
  };

  // 桌面应用：网址 / 自定义 HTML 铺满整页
  apps.forEach(function (a) {
    if (a.mode === 'link') return;
    SCREENS['app' + a.id] = {
      title: a.name, frame: true,
      extra: a.mode === 'web' ? '<a class="open-ext" ' + DQ.linkAttrs(a.url) + '>浏览器打开 ↗</a>' : '',
      html: function () { return DQ.appFrame(a); },
      wire: +a.page_w > 0 ? function (el) { DQ.fitCrop(el); } : null
    };
  });

  /* ================= 打开 / 关闭 App 页 ================= */
  var current = null;
  function openScreen(id) {
    var s = SCREENS[id];
    if (!s) return;
    if (current) closeScreen(true);
    var el = document.createElement('section');
    el.className = 'ios-screen' + (s.dark ? ' dark' : '') + (s.frame ? ' frame' : '');
    el.innerHTML = '<header class="ios-nav"><h1>' + esc(s.title) + '</h1>' + (s.extra || '') + '<button class="done" type="button">完成</button></header>' +
      '<div class="ios-scroll">' + s.html() + '</div><button class="home-bar" type="button" aria-label="回到主屏"></button>';
    document.body.appendChild(el);
    void el.offsetWidth;
    requestAnimationFrame(function () { el.classList.add('open'); });
    document.body.classList.add('app-open');
    tint(s.dark ? '#121018' : '#f2f2f7');
    el.querySelector('.done').addEventListener('click', function () { closeScreen(); });
    el.querySelector('.home-bar').addEventListener('click', function () { closeScreen(); });
    if (s.wire) s.wire(el);
    current = el;
  }
  function closeScreen(instant) {
    var el = current;
    if (!el) return;
    current = null;
    document.body.classList.remove('app-open');
    if (instant) return el.remove();
    tint(homeTint);
    el.classList.remove('open');
    setTimeout(function () { el.remove(); }, 380);
  }

  /* ================= Safari 顶部 / 底部栏的颜色 ================= */
  // 浏览器状态栏、底部工具栏背后的颜色跟着当前画面走：主屏取壁纸上下边缘的颜色，打开 App 页取页面底色
  var themeMeta = document.querySelector('meta[name="theme-color"]'), homeTint = { top: '', bottom: '' };
  function tint(c) {
    var top = typeof c === 'string' ? c : c.top, bottom = typeof c === 'string' ? c : c.bottom;
    if (top) themeMeta.setAttribute('content', top);
    // 新版 Safari（iOS 26）不看 theme-color，上下栏取的是 body 的底色，所以 html、body 都要设
    document.documentElement.style.backgroundColor = bottom || top || '';
    document.body.style.backgroundColor = top || bottom || '';
  }
  (function sampleWallpaper() {
    var bg = getComputedStyle(document.body);
    homeTint.top = homeTint.bottom = bg.backgroundColor;
    tint(homeTint);
    var m = /url\(["']?([^"')]+)["']?\)/.exec(bg.backgroundImage);
    if (!m || /^data:/.test(m[1])) return;
    var img = new Image();
    img.onload = function () {
      try {
        var c = document.createElement('canvas'), x = c.getContext('2d');
        c.width = 8; c.height = 32;
        x.drawImage(img, 0, 0, 8, 32);
        var avg = function (y) {
          var d = x.getImageData(0, y, 8, 1).data, r = 0, g = 0, b = 0;
          for (var i = 0; i < d.length; i += 4) { r += d[i]; g += d[i + 1]; b += d[i + 2]; }
          return 'rgb(' + Math.round(r / 8) + ',' + Math.round(g / 8) + ',' + Math.round(b / 8) + ')';
        };
        homeTint = { top: avg(0), bottom: avg(31) };
        if (!current) tint(homeTint);
      } catch (e) {}
    };
    img.src = m[1];
  })();

  /* ================= 禁止缩放 ================= */
  // iOS Safari 忽略 viewport 里的 user-scalable=no，双指缩放要自己拦（双击放大由 CSS touch-action 禁掉）
  ['gesturestart', 'gesturechange', 'gestureend'].forEach(function (t) {
    document.addEventListener(t, function (e) { e.preventDefault(); }, { passive: false });
  });
  document.addEventListener('touchmove', function (e) { if (e.touches.length > 1) e.preventDefault(); }, { passive: false });

  /* ================= 二维码面板 ================= */
  var mask = document.querySelector('.ios-sheet-mask'), sheet = document.querySelector('.ios-sheet');
  function openQr(l) {
    sheet.innerHTML = '<h3>' + esc(l.tip || l.name) + '</h3>' +
      '<div class="qr-box">' + (l.qrcode ? '<img class="qr-long" src="' + esc(l.qrcode) + '" alt="二维码">' : '<div class="qr-none">还没有上传二维码</div>') + '</div>' +
      '<p>长按二维码识别，或截图后用微信扫一扫</p><button type="button">关闭</button>';
    sheet.querySelector('button').addEventListener('click', closeQr);
    mask.classList.add('open');
    sheet.classList.add('open');
  }
  function closeQr() { mask.classList.remove('open'); sheet.classList.remove('open'); }
  mask.addEventListener('click', closeQr);

  document.addEventListener('click', function (e) {
    // 主屏、Dock 上的外链：B站、X 等个人主页优先拉起 App
    var ext = e.target.closest('a.ios-app[href^="http"]');
    if (ext && DQ.openInApp(ext.href)) return e.preventDefault();
    var a = e.target.closest('[data-act]');
    if (a) return openScreen(a.dataset.act);
    var q = e.target.closest('[data-qr]');
    if (q) {
      var l = links.filter(function (x) { return String(x.id) === q.dataset.qr; })[0];
      if (l) openQr(l);
    }
  });

  /* ================= 时钟 / 在线 / 锁屏 ================= */
  var clock = document.getElementById('ios-clock'), wTime = document.getElementById('w-time'), wDate = document.getElementById('w-date');
  function tick() {
    var d = new Date();
    clock.textContent = DQ.timeText(d);
    wTime.textContent = DQ.timeText(d);
    wDate.textContent = DQ.dateText(d);
  }
  tick();
  setInterval(tick, 10000);
  DQ.trackPage('home');
  DQ.protect();
  // 手机上没有自定义菜单，「自定义」也按禁止处理，免得长按弹出系统菜单
  // 二维码图片（.qr-long）放行，安卓手机长按才能识别
  if (site.ctxMode === 'custom') document.addEventListener('contextmenu', function (e) { if (!e.target.closest('input, textarea, .qr-long')) e.preventDefault(); });
  DQ.lockscreen();
})();
