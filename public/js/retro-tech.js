/* RetroTech - JavaScript dasar (Vanilla). Tanpa dependency selain Bootstrap bundle. */
(function () {
  'use strict';

  /* 1. Konfirmasi (form bertanda data-confirm) dan loading state (data-retro-loading).
        Loading state mencegah kirim ganda dan memberi umpan balik visual. */
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.hasAttribute('data-confirm') && !window.confirm(form.getAttribute('data-confirm'))) {
      event.preventDefault();
      return;
    }

    if (!form.hasAttribute('data-retro-loading')) return;

    if (form.dataset.submitting === '1') {
      event.preventDefault();
      return;
    }
    form.dataset.submitting = '1';

    var button = form.querySelector('[type="submit"]');
    if (!button) return;

    var label = button.getAttribute('data-loading-text') || 'Memproses...';
    button.dataset.originalHtml = button.innerHTML;
    button.classList.add('is-loading');
    button.setAttribute('aria-busy', 'true');
    button.innerHTML =
      '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + label;

    // Dinonaktifkan setelah event submit selesai agar form tetap terkirim.
    setTimeout(function () { button.disabled = true; }, 0);
  });

  /* 2. Pulihkan tombol bila halaman dimuat dari cache tombol "Kembali". */
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    document.querySelectorAll('form[data-retro-loading]').forEach(function (form) {
      form.dataset.submitting = '0';
      var button = form.querySelector('[type="submit"]');
      if (button && button.dataset.originalHtml) {
        button.innerHTML = button.dataset.originalHtml;
        button.disabled = false;
        button.classList.remove('is-loading');
        button.removeAttribute('aria-busy');
      }
    });
  });

  /* 3. Tampilkan/sembunyikan kata sandi. */
  document.querySelectorAll('[data-toggle-password]').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
      var input = document.querySelector(toggle.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
      toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      var icon = toggle.querySelector('i');
      if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  });
})();