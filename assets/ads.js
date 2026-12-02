// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE
// assets/ads.js — v8 廣告延遲載入器
// 同一位置只初始化一次；AdSense 與第三方 fallback 不會同時顯示。
(function () {
  'use strict';

  var units = [];
  var modalRoot = document.getElementById('modal-overlay');
  var observer = null;

  function isModalUnit(unit) {
    return !!(modalRoot && modalRoot.contains(unit));
  }

  function pushAd() {
    try {
      (window.adsbygoogle = window.adsbygoogle || []).push({});
    } catch (e) {
      // AdSense 尚未載入或封鎖時不影響第三方 fallback
    }
  }

  // 把 <template> 內的第三方 HTML 放進目前位置；若含 script，重新建立節點以正常執行。
  function injectThirdParty(unit) {
    var tpl = unit.querySelector('template.ad-third-party-template');
    var holder = unit.querySelector('.ad-third-party');
    if (!tpl || !holder || holder.getAttribute('data-ad-loaded') === '1') return false;

    var fragment = tpl.content.cloneNode(true);
    var scripts = Array.prototype.slice.call(fragment.querySelectorAll('script'));
    scripts.forEach(function (old) {
      var fresh = document.createElement('script');
      Array.prototype.slice.call(old.attributes).forEach(function (attr) {
        fresh.setAttribute(attr.name, attr.value);
      });
      if (old.textContent) fresh.textContent = old.textContent;
      old.parentNode.replaceChild(fresh, old);
    });
    holder.appendChild(fragment);
    holder.setAttribute('data-ad-loaded', '1');
    holder.style.display = 'block';
    return true;
  }

  function showFallback(unit, ins) {
    var holder = unit.querySelector('.ad-adsense');
    if (holder) holder.style.display = 'none';
    if (ins) ins.style.display = 'none';
    if (injectThirdParty(unit)) unit.setAttribute('data-ad-fallback-shown', '1');
  }

  function loadAdsense(unit) {
    var holder = unit.querySelector('.ad-adsense');
    if (!holder || holder.getAttribute('data-ad-loaded') === '1') return null;
    var client = unit.getAttribute('data-ad-client') || '';
    var slot = unit.getAttribute('data-ad-slot') || '';
    if (!client || !slot) return null;

    var ins = document.createElement('ins');
    ins.className = 'adsbygoogle';
    ins.style.display = 'block';
    ins.setAttribute('data-ad-client', client);
    ins.setAttribute('data-ad-slot', slot);
    ins.setAttribute('data-ad-format', unit.getAttribute('data-ad-format') || 'auto');
    ins.setAttribute('data-full-width-responsive', 'true');
    holder.appendChild(ins);
    holder.setAttribute('data-ad-loaded', '1');
    holder.setAttribute('aria-hidden', 'false');
    pushAd();
    return ins;
  }
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

  // 模式③：AdSense 優先；若 unfilled 或長時間沒有 filled 狀態，才顯示第三方 fallback。
  function watchAdsenseFallback(unit, ins) {
    if (!ins || unit.getAttribute('data-ad-mode') !== 'adsense_fallback') return;
    if (!unit.querySelector('template.ad-third-party-template')) return;

    var attempts = 0;
    function check() {
      var status = ins.getAttribute('data-ad-status');
      var height = ins.getBoundingClientRect().height;
      if (status === 'unfilled') {
        showFallback(unit, ins);
        return;
      }
      if (status !== 'filled' && attempts >= 6 && height < 12) {
        showFallback(unit, ins);
        return;
      }
      attempts++;
      if (attempts < 9) window.setTimeout(check, 1000);
    }
    window.setTimeout(check, 1200);
  }

  // 模式①／②：若 AdSense 一直沒有填充，收合空白版位，避免留下大片空白。
  function watchUnfilled(unit, ins) {
    if (!ins) return;
    var attempts = 0;
    function check() {
      if (unit.getAttribute('data-ad-fallback-shown') === '1') return;
      var status = ins.getAttribute('data-ad-status');
      if (status === 'filled') return;
      // AdSense 已明確回報 unfilled，立刻收合，避免留下空白版位。
      if (status === 'unfilled') {
        unit.classList.add('ad-unit-empty');
        return;
      }
      // 沒有 filled 狀態且高度仍是 0，代表廣告沒有載入或外掛被封鎖。
      var height = ins.getBoundingClientRect().height;
      if (attempts >= 5 && height < 12) {
        unit.classList.add('ad-unit-empty');
        return;
      }
      attempts++;
      if (attempts < 8) window.setTimeout(check, 1000);
    }
    window.setTimeout(check, 1200);
  }

  function activate(unit) {
    if (!unit || unit.getAttribute('data-ad-loaded') === '1') return;
    unit.setAttribute('data-ad-loaded', '1');

    var mode = unit.getAttribute('data-ad-mode') || 'adsense_single';
    if (mode === 'third_party') {
      if (!injectThirdParty(unit)) unit.classList.add('ad-unit-empty');
      return;
    }

    var ins = loadAdsense(unit);
    if (mode === 'adsense_fallback') {
      if (unit.querySelector('template.ad-third-party-template')) {
        watchAdsenseFallback(unit, ins);
      } else {
        watchUnfilled(unit, ins);
      }
    } else {
      watchUnfilled(unit, ins);
    }
  }

  function observe(unit) {
    if (isModalUnit(unit)) return; // Modal 內廣告等彈窗打開後再載入
    if (!('IntersectionObserver' in window)) {
      activate(unit);
      return;
    }
    observer.observe(unit);
  }

  function init() {
    units = Array.prototype.slice.call(document.querySelectorAll('.ad-unit[data-ad-position]'));
    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          activate(entry.target);
          observer.unobserve(entry.target);
        });
      }, { rootMargin: '240px 0px', threshold: 0.01 });
    }
    units.forEach(observe);
  }
// 該專案由 TManOxO 及 AI 建立而成
// 作者 Github: @TManOxO
// 專案倉庫：TManOxO/Omni‑AIO‑Hub
// 本檔隨專案依 MIT License 授權，完整條件參閱專案根目錄 LICENSE

  // index.php 的 openModal() 會發出這個事件；只有此時才載入 modal 內的廣告。
  document.addEventListener('sr:modal-open', function (event) {
    var root = (event && event.detail && event.detail.root) || modalRoot;
    if (!root) return;
    Array.prototype.slice.call(root.querySelectorAll('.ad-unit[data-ad-position]')).forEach(activate);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
