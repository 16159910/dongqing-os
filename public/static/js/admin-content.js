/**
 * 后台「桌面内容」列表页共用逻辑：加载、搜索、新增/编辑弹窗、保存、删除、上传图片。
 * 页面只写自己的表格和表单，调用：
 *   ContentPage({ base: '/admin/video', name: '视频', label: 'title', defaults: {...}, extra: { data, methods, computed } })
 */
window.ContentPage = function (opt) {
  const extra = opt.extra || {};
  const app = _createAdminApp({
    delimiters: ['[[', ']]'],
    data() {
      return Object.assign({
        list: [], loading: true, keyword: '',
        modal: { show: false, saving: false, uploading: '', form: {} }
      }, extra.data ? extra.data() : {});
    },
    computed: extra.computed || {},
    watch: extra.watch || {},
    mounted() {
      document.getElementById('skeleton')?.remove();
      this.load();
    },
    methods: Object.assign({
      async load() {
        this.loading = true;
        const r = await BizHelper.get(opt.base + '/list?' + new URLSearchParams({ keyword: this.keyword }));
        this.loading = false;
        if (r.code !== 0) return BizHelper.toast(r.msg, 'error');
        this.list = r.data.list;
      },
      openEdit(item) {
        // 新增时排序默认排到最后
        const next = this.list.reduce((m, x) => Math.max(m, Number(x.sort) || 0), 0) + 1;
        this.modal = { show: true, saving: false, uploading: '', form: item ? { ...item } : { id: 0, ...opt.defaults, sort: next, status: 1 } };
      },
      async save() {
        this.modal.saving = true;
        const r = await BizHelper.request(opt.base + '/save', this.modal.form);
        this.modal.saving = false;
        if (r.code !== 0) return BizHelper.toast(r.msg, 'error');
        this.modal.show = false;
        BizHelper.toast('已保存');
        this.load();
      },
      async del(item) {
        if (!await BizHelper.confirm('确定删除「' + item[opt.label] + '」吗？')) return;
        const r = await BizHelper.request(opt.base + '/delete', { id: item.id });
        if (r.code !== 0) return BizHelper.toast(r.msg, 'error');
        BizHelper.toast('已删除');
        this.load();
      },
      async toggle(item) {
        const r = await BizHelper.request(opt.base + '/save', { ...item, status: item.status == 1 ? 0 : 1 });
        if (r.code !== 0) return BizHelper.toast(r.msg, 'error');
        this.load();
      },
      /** 上传图片写进表单字段 field */
      async upload(e, field) {
        const file = e.target.files[0];
        e.target.value = '';
        if (!file) return;
        this.modal.uploading = field;
        const r = await BizHelper.upload(opt.base + '/upload', file);
        this.modal.uploading = '';
        if (r.code !== 0) return BizHelper.toast(r.msg, 'error');
        this.modal.form[field] = r.data.url;
      }
    }, extra.methods || {})
  });
  app.component('cat-manager', window.CatManager);
  return app;
};

/**
 * 分类管理按钮 + 弹窗：新增、改名、排序、删除。
 *   <cat-manager scope="nav" title="分类" @changed="names => ..."></cat-manager>
 * 改名 / 删除会同步改掉内容里的分类；保存后 emit changed（最新分类名数组）
 */
window.CatManager = {
  delimiters: ['[[', ']]'],
  props: {
    scope: { type: String, required: true },
    title: { type: String, default: '分类' }
  },
  emits: ['changed'],
  data: () => ({ show: false, loading: false, saving: false, rows: [], newName: '' }),
  template: `
    <button type="button" class="btn-default" @click="open"><i class="fa-solid fa-folder-tree"></i> [[ title ]]管理</button>
    <teleport to="body">
      <div class="modal-mask" v-if="show" @click.self="show = false">
        <div class="modal-box cat-mgr" style="width:520px">
          <div class="modal-header">
            <h4>[[ title ]]管理</h4>
            <button class="modal-close" @click="show = false"><i class="fa-solid fa-xmark"></i></button>
          </div>
          <div class="modal-body">
            <div v-if="loading" class="biz-loading"></div>
            <template v-else>
              <div class="cat-mgr-add">
                <input class="form-input" v-model.trim="newName" maxlength="20" :placeholder="'新' + title + '名称'" @keyup.enter="add">
                <button type="button" class="btn-primary" @click="add"><i class="fa-solid fa-plus"></i> 添加</button>
              </div>
              <div class="cat-mgr-list" v-if="rows.length">
                <div class="cat-mgr-row" v-for="(r, i) in rows" :key="r.key">
                  <span class="cat-mgr-no">[[ i + 1 ]]</span>
                  <input class="form-input" v-model.trim="r.name" maxlength="20">
                  <span class="cat-mgr-count">[[ r.old ? r.count + ' 项' : '新' ]]</span>
                  <button type="button" class="cat-mgr-btn" title="上移" :disabled="i === 0" @click="move(i, -1)"><i class="fa-solid fa-arrow-up"></i></button>
                  <button type="button" class="cat-mgr-btn" title="下移" :disabled="i === rows.length - 1" @click="move(i, 1)"><i class="fa-solid fa-arrow-down"></i></button>
                  <button type="button" class="cat-mgr-btn del" title="删除" @click="remove(i)"><i class="fa-solid fa-trash-can"></i></button>
                </div>
              </div>
              <div v-else class="biz-empty" style="padding:30px 0"><i class="fa-solid fa-folder-open"></i><p>还没有[[ title ]]</p></div>
              <div class="form-hint">顺序就是前台显示的顺序；改名会同步改掉已有内容的[[ title ]]。保存后才生效</div>
            </template>
          </div>
          <div class="modal-footer">
            <button class="btn-default" @click="show = false">取消</button>
            <button class="btn-primary" :disabled="saving || loading" @click="save">[[ saving ? '保存中…' : '保存' ]]</button>
          </div>
        </div>
      </div>
    </teleport>
  `,
  methods: {
    async open() {
      this.show = true;
      this.loading = true;
      this.newName = '';
      const r = await BizHelper.get('/admin/category/list?scope=' + this.scope);
      this.loading = false;
      if (r.code !== 0) { this.show = false; return BizHelper.toast(r.msg, 'error'); }
      this.fill(r.data);
    },
    fill(list) {
      this.rows = list.map((x, i) => ({ key: 'o' + i, name: x.name, old: x.name, count: x.count }));
    },
    add() {
      if (!this.newName) return;
      if (this.rows.some(r => r.name === this.newName)) return BizHelper.toast('已经有这个' + this.title + '了', 'error');
      this.rows.push({ key: 'n' + Date.now(), name: this.newName, old: '', count: 0 });
      this.newName = '';
    },
    move(i, d) {
      const r = this.rows.splice(i, 1)[0];
      this.rows.splice(i + d, 0, r);
    },
    async remove(i) {
      const r = this.rows[i];
      if (r.count > 0 && !await BizHelper.confirm('「' + r.old + '」下有 ' + r.count + ' 项内容，删除后它们会变成不分类，确定吗？')) return;
      this.rows.splice(i, 1);
    },
    async save() {
      this.saving = true;
      const r = await BizHelper.request('/admin/category/save', { scope: this.scope, items: this.rows.map(x => ({ name: x.name, old: x.old })) });
      this.saving = false;
      if (r.code !== 0) return BizHelper.toast(r.msg, 'error');
      this.fill(r.data);
      this.show = false;
      BizHelper.toast('已保存');
      this.$emit('changed', r.data.map(x => x.name));
    }
  }
};
