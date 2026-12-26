(function () {
  'use strict';

  function getCsrf() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function toast(msg, ms) {
    var el = document.getElementById('qqkk-toast');
    if (!el) return;
    el.textContent = msg;
    el.style.display = 'block';
    clearTimeout(window.__qqkkToastT);
    window.__qqkkToastT = setTimeout(function () {
      el.style.display = 'none';
    }, ms || 2600);
  }

  function modal(title, bodyText) {
    var box = document.getElementById('qqkk-modal');
    var t = document.getElementById('qqkk-modal-title');
    var b = document.getElementById('qqkk-modal-body');
    if (!box || !t || !b) return;
    t.textContent = title || 'Notice';
    b.textContent = bodyText || '';
    box.style.display = 'flex';
  }

  function closeModal() {
    var box = document.getElementById('qqkk-modal');
    if (box) box.style.display = 'none';
  }

  function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        toast('Copied: ' + text);
      }).catch(function () {
        toast('Copy failed. Please select and copy manually.');
      });
    } else {
      var ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand('copy');
        toast('Copied: ' + text);
      } catch (e) {
        toast('Copy failed.');
      }
      document.body.removeChild(ta);
    }
  }

  window.QQKK = {
    csrf: getCsrf,
    toast: toast,
    modal: modal,
    closeModal: closeModal,
    copyText: copyText,
  };

  // Safe declarative copy buttons (avoids inline JS string interpolation)
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-copy]');
    if (btn) {
      copyText(btn.getAttribute('data-copy') || '');
    }
  });

  // Sync bound withdrawal wallet number when switching payment method
  var wdSel = document.getElementById('wd-method-sel');
  var wdInput = document.getElementById('wd-dest-input');
  if (wdSel && wdInput) {
    wdSel.addEventListener('change', function () {
      var opt = wdSel.options[wdSel.selectedIndex];
      var bound = opt ? (opt.getAttribute('data-bound') || '') : '';
      if (bound) {
        wdInput.value = bound;
      }
    });
  }

  // Prevent accidental double form submissions
  document.querySelectorAll('form[data-lock-submit]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.dataset.orig = btn.textContent;
        btn.textContent = 'Processing...';
      }
    });
  });

  // Home Banner Carousel
  var carousel = document.getElementById('qqkk-carousel');
  if (carousel && carousel.children.length > 1) {
    var idx = 0;
    setInterval(function () {
      idx = (idx + 1) % carousel.children.length;
      carousel.style.transform = 'translateX(-' + (idx * 100) + '%)';
    }, 4000);
  }

  // Home Game Category Filter + Live Search + Honest API Launch Modal
  var grid = document.getElementById('qqkk-games-grid');
  if (grid) {
    var activeCat = 'all';
    var searchEl = document.getElementById('qqkk-game-search');
    var emptyEl = document.getElementById('qqkk-games-empty');
    var cards = Array.prototype.slice.call(grid.querySelectorAll('.qqkk-game-card'));

    function applyFilter() {
      var q = searchEl ? searchEl.value.trim().toLowerCase() : '';
      var visible = 0;
      cards.forEach(function (card) {
        var cats = (card.dataset.cats || '').split(',');
        var title = card.dataset.title || '';
        var prov = card.dataset.provider || '';
        var catMatch = activeCat === 'all' || cats.indexOf(activeCat.toLowerCase()) !== -1;
        var qMatch = !q || title.indexOf(q) !== -1 || prov.indexOf(q) !== -1;
        var show = catMatch && qMatch;
        card.style.display = show ? 'flex' : 'none';
        if (show) visible++;
      });
      if (emptyEl) emptyEl.style.display = visible === 0 ? 'block' : 'none';
    }

    document.querySelectorAll('.qqkk-cat-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeCat = btn.dataset.cat || 'all';
        document.querySelectorAll('.qqkk-cat-btn').forEach(function (b) {
          b.style.borderColor = 'rgba(255,255,255,0.1)';
          b.style.background = 'rgba(0,0,0,0.28)';
        });
        btn.style.borderColor = '#fde047';
        btn.style.background = 'linear-gradient(135deg,#15803d,#0f5132)';
        applyFilter();
      });
    });

    if (searchEl) {
      searchEl.addEventListener('input', applyFilter);
    }

    cards.forEach(function (card) {
      card.addEventListener('click', function () {
        var id = card.dataset.id;
        if (id) {
          window.location.href = 'index.php?page=demo-game&id=' + encodeURIComponent(id);
        }
      });
    });
  }

  // Scroll support chat to bottom & gentle polling
  var csBox = document.getElementById('cs-messages');
  if (csBox) {
    csBox.scrollTop = csBox.scrollHeight;
  }
  if (window.QQKK_SUPPORT_POLL && csBox) {
    var lastCount = csBox.children.length;
    setInterval(function () {
      fetch('api/support.php?action=messages')
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok || !Array.isArray(d.items)) return;
          if (d.items.length + 1 !== lastCount) {
            window.location.reload();
          }
        })
        .catch(function () {});
    }, 10000);
  }
})();
