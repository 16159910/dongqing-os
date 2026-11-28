/**
 * 后台「桌面内容」列表页共用逻辑：加载、搜索、新增/编辑弹窗、保存、删除、上传图片。
 * 页面只写自己的表格和表单，调用：
 *   ContentPage({ base: '/admin/video', name: '视频', label: 'title', defaults: {...}, extra: { data, methods, computed } })
 */
window.ContentPage = function (opt) {
  const extra = opt.extra || {};
  return _createAdminApp({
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
};
