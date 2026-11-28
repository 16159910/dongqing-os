"""
前台图标瘦身：只把前台真正用到的 Font Awesome 图标打包成小字体。

完整的 Font Awesome 有 100KB CSS + 300KB 字体，前台只用到几十个图标。
这个脚本扫描前台 JS / 模板里出现的 fa-xxx，生成：
    public/static/lib/fa-lite/fa-lite.css
    public/static/lib/fa-lite/fa-{solid,regular,brands}.woff2

前台新增图标后重新跑一次（需要 fonttools + brotli）：
    python3 -m venv /tmp/ftenv && /tmp/ftenv/bin/pip install fonttools brotli
    /tmp/ftenv/bin/python tools/build_icons.py
后台仍然用完整版，不受影响。
"""
import hashlib
import pathlib
import re

from fontTools import subset

ROOT = pathlib.Path(__file__).resolve().parent.parent
FA = ROOT / 'public/static/lib/fontawesome'
OUT = ROOT / 'public/static/lib/fa-lite'
SCAN = [*(ROOT / 'public/static/js/os').glob('*.js'), *(ROOT / 'app/home/view').rglob('*.html')]
STYLES = {'solid': ('fa-solid-900.woff2', 900, 'Free'), 'regular': ('fa-regular-400.woff2', 400, 'Free'), 'brands': ('fa-brands-400.woff2', 400, 'Brands')}
NOT_ICONS = {'fa-solid', 'fa-regular', 'fa-brands', 'fa-lite'}

css = (FA / 'css/all.min.css').read_text()
used = sorted({m for f in SCAN for m in re.findall(r'fa-[a-z0-9-]+', f.read_text())} - NOT_ICONS)

rules, codes, missing = [], set(), []
for name in used:
    # 形如 .fa-compass:before{content:"\f14e"}，可能和别名写在一起
    m = re.search(r'(?:^|[,}])\.' + re.escape(name) + r':before[^{]*\{content:"\\([0-9a-f]+)"', css)
    if not m:
        missing.append(name)
        continue
    codes.add(int(m.group(1), 16))
    rules.append('.%s:before{content:"\\%s"}' % (name, m.group(1)))

OUT.mkdir(exist_ok=True)
faces = []
for style, (src, weight, family) in STYLES.items():
    opts = subset.Options()
    opts.flavor = 'woff2'
    opts.layout_features = ['*']
    font = subset.load_font(str(FA / 'webfonts' / src), opts)
    sub = subset.Subsetter(opts)
    sub.populate(unicodes=codes)
    sub.subset(font)
    dest = OUT / ('fa-%s.woff2' % style)
    subset.save_font(font, str(dest), opts)
    # 地址带上内容指纹：图标变了地址就变，浏览器不会继续用缓存里的旧字体
    ver = hashlib.md5(dest.read_bytes()).hexdigest()[:8]
    faces.append('@font-face{font-family:"FA6 %s";font-style:normal;font-weight:%d;font-display:block;src:url(fa-%s.woff2?v=%s) format("woff2")}'
                 % (family, weight, style, ver))
    print('%-8s %6d 字节' % (style, dest.stat().st_size))

base = ('.fa-solid,.fa-regular,.fa-brands{-moz-osx-font-smoothing:grayscale;-webkit-font-smoothing:antialiased;'
        'display:inline-block;font-style:normal;font-variant:normal;line-height:1;text-rendering:auto}'
        '.fa-solid,.fa-regular{font-family:"FA6 Free"}.fa-solid{font-weight:900}.fa-regular{font-weight:400}'
        '.fa-brands{font-family:"FA6 Brands";font-weight:400}')
(OUT / 'fa-lite.css').write_text('/* 由 tools/build_icons.py 生成，勿手改 */\n' + ''.join(faces) + base + ''.join(rules) + '\n')
print('图标 %d 个：%s' % (len(rules), ' '.join(used)))
if missing:
    print('没找到（可能不是图标名，忽略即可）：', ' '.join(missing))
