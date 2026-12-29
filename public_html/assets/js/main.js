/*
 * main.js - Menu mobile, dropdown Produk, dan header sticky.
 */
(function () {
  'use strict';

  var header = document.getElementById('siteHeader');
  var menu = document.getElementById('mobileMenu');
  var backdrop = document.getElementById('menuBackdrop');
  var toggle = document.querySelector('.menu-toggle');
  var closeBtn = document.querySelector('.mobile-close');

  function setMenu(open) {
    if (!menu || !backdrop) return;
    menu.classList.toggle('is-open', open);
    backdrop.classList.toggle('is-open', open);
    menu.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (toggle) {
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    document.body.style.overflow = open ? 'hidden' : '';
  }

  if (toggle) {
    toggle.addEventListener('click', function () {
      setMenu(!menu.classList.contains('is-open'));
    });
  }
  if (closeBtn) {
    closeBtn.addEventListener('click', function () { setMenu(false); });
  }
  if (backdrop) {
    backdrop.addEventListener('click', function () { setMenu(false); });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setMenu(false);
      closeDropdowns();
    }
  });

  // Dropdown Produk (desktop hover, semua ukuran lewat klik).
  var dropToggles = document.querySelectorAll('.menu-drop-toggle');
  function closeDropdowns() {
    document.querySelectorAll('.menu-dropdown-parent.is-open').forEach(function (el) {
      el.classList.remove('is-open');
      var b = el.querySelector('.menu-drop-toggle');
      if (b) b.setAttribute('aria-expanded', 'false');
      var d = el.querySelector('.menu-dropdown');
      if (d) d.classList.remove('show');
    });
  }

  dropToggles.forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var parent = btn.closest('.menu-dropdown-parent');
      if (!parent) return;
      var open = parent.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      var drop = parent.querySelector('.menu-dropdown');
      if (drop) drop.classList.toggle('show', open);
    });
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.menu-dropdown-parent')) {
      closeDropdowns();
    }
  });

  // Header sticky saat halaman digulir.
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-sticky', window.scrollY > 80);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
})();
