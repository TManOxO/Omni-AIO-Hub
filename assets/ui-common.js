// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
/* assets/ui-common.js — v9.8 全站共用小工具
   srhToast(msg)：右下（手機底部）彈出「已保存」之類提示，所有 ⠿ 拖曳排序共用 */
(function () {
  if (window.srhToast) return;
  window.srhToast = function (msg, ok) {
    var el = document.getElementById('srh-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'srh-toast';
      el.className = 'srh-toast';
      document.body.appendChild(el);
    }
    el.textContent = msg || '已保存';
    if (ok === false) el.classList.add('is-error');
    else el.classList.remove('is-error');
    el.classList.add('show');
    clearTimeout(el.__timer);
    el.__timer = setTimeout(function () { el.classList.remove('show'); }, 1600);
  };
})();

/* 切換分頁下拉（<details>）：點選單外面即收起；開另一個時自動關上其他 */
(function () {
  function closeAll(except) {
    document.querySelectorAll('details.section-switch-menu[open]').forEach(function (d) {
      if (d !== except) d.open = false;
    });
  }
  document.addEventListener('click', function (e) {
    var inside = e.target.closest && e.target.closest('details.section-switch-menu');
    closeAll(inside);
    if (inside && e.target.closest('a.section-switch-item')) {
      setTimeout(function () { inside.open = false; }, 0);
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAll(null);
  });
})();
