// 文章阅读页（手机）：访问统计 + 按后台设置处理右键 / F12。没有任何依赖
(function () {
  var b = document.body;
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  var d = new Date(), today = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  function firstToday(key) {
    try {
      var s = JSON.parse(localStorage.getItem('dq_seen') || '{}');
      if (s.d !== today) s = { d: today, k: {} };
      if (s.k[key]) return 0;
      s.k[key] = 1;
      localStorage.setItem('dq_seen', JSON.stringify(s));
      return 1;
    } catch (e) { return 0; }
  }
  var id = b.getAttribute('data-article');
  var page = id ? 'article:' + id : 'home';
  var land = 0, ref = '';
  try { if (!sessionStorage.getItem('dq_land')) { land = 1; sessionStorage.setItem('dq_land', '1'); } } catch (e) { land = 1; }
  if (land && document.referrer) { try { ref = new URL(document.referrer).hostname; } catch (e) {} }
  try {
    fetch('/t?e=pv&p=' + encodeURIComponent(page) + '&u=' + firstToday('p:' + page) + '&v=' + firstToday('visit') +
      '&l=' + land + '&r=' + encodeURIComponent(ref), { keepalive: true }).catch(function () {});
  } catch (e) {}

  // 窗口变宽（超过 740px）就换成电脑版：进桌面并打开对应窗口
  (function () {
    var mobileUa = /iPhone|iPod|Android.*Mobile|HarmonyOS.*Mobile|Windows Phone/i.test(navigator.userAgent);
    function check() {
      // 爬虫、或者从桌面「在新页面打开」进来的，固定看这个页面，不切换
      if (mobileUa || b.getAttribute('data-bot') === '1' || b.getAttribute('data-read') === '1' || window.innerWidth <= 740) return;
      document.cookie = 'dq_view=mac;path=/;max-age=31536000;samesite=lax';
      location.reload();
    }
    check();
    var t = null;
    window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(check, 250); });
  })();

  // 全局右键 / F12 设置（文章页没有自定义菜单，「自定义」也按禁止处理）
  if (b.getAttribute('data-ctx') !== 'native') {
    document.addEventListener('contextmenu', function (e) {
      if (!e.target.closest('input, textarea, .qr-long')) e.preventDefault();   // 二维码放行，长按才能识别
    });
  }
  if (b.getAttribute('data-nodev') === '1') {
    window.addEventListener('keydown', function (e) {
      var k = (e.key || '').toUpperCase(), m = e.ctrlKey || e.metaKey;
      if (k === 'F12' || (m && e.shiftKey && 'IJC'.indexOf(k) >= 0 && k) || (e.metaKey && e.altKey && /Key[IJCU]/.test(e.code)) || (e.ctrlKey && !e.shiftKey && k === 'U')) {
        e.preventDefault();
      }
    }, true);
  }

  // 网址导航里的小程序码 / 二维码：点了弹出大图，手机上长按识别
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-qr]');
    if (!a) return;
    e.preventDefault();
    var mask = document.createElement('div');
    mask.className = 'qr-pop';
    mask.innerHTML = '<div class="qr-pop-box"><b></b><img class="qr-long" alt=""><p>长按图片识别，或用微信扫一扫</p>' +
      '<a class="qr-pop-more"></a><button type="button" class="qr-pop-x" aria-label="关闭">×</button></div>';
    mask.querySelector('b').textContent = a.getAttribute('data-qr-name') || '';
    mask.querySelector('img').src = a.getAttribute('data-qr');
    var more = mask.querySelector('.qr-pop-more');
    more.href = a.getAttribute('href');
    more.textContent = '查看介绍 ›';
    mask.addEventListener('click', function (ev) {
      if (ev.target === mask || ev.target.closest('.qr-pop-x')) mask.remove();
    });
    document.body.appendChild(mask);
  });
})();
