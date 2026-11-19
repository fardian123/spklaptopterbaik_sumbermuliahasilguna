/* Validasi sisi klien untuk form pencarian publik. Validasi server tetap menjadi sumber kebenaran. */
(function () {
  'use strict';

  var form = document.querySelector('[data-public-search]');
  if (!form) { return; }

  var MAX = 1000000000;
  var minInput = form.elements['min'];
  var maxInput = form.elements['max'];
  var button = form.querySelector('[type="submit"]');
  var buttonHtml = button ? button.innerHTML : '';

  function digits(value) { return (value || '').replace(/\D/g, ''); }

  function format(value) {
    var d = digits(value).replace(/^0+(?=\d)/, '');
    return d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function errorBox(name) { return form.querySelector('[data-error="' + name + '"]'); }

  function setError(name, message) {
    var box = errorBox(name);
    if (box) { box.textContent = message || ''; }
    var field = form.elements[name];
    if (field && field.nodeType === 1) {
      field.classList.toggle('is-invalid', !!message);
      if (message) { field.setAttribute('aria-invalid', 'true'); } else { field.removeAttribute('aria-invalid'); }
    }
  }

  function validate() {
    var first = null;
    ['min', 'max', 'keperluan'].forEach(function (n) { setError(n, ''); });

    var a = digits(minInput.value);
    var b = digits(maxInput.value);

    function fail(name, message, el) {
      setError(name, message);
      if (!first) { first = el; }
    }

    if (a !== '' && (a.length > 12 || Number(a) > MAX)) { fail('min', 'Harga minimum tidak boleh lebih dari Rp 1.000.000.000.', minInput); }
    if (b !== '' && (b.length > 12 || Number(b) > MAX)) { fail('max', 'Harga maksimum tidak boleh lebih dari Rp 1.000.000.000.', maxInput); }
    if (!first && a !== '' && b !== '' && Number(a) > Number(b)) {
      fail('max', 'Harga maksimum tidak boleh lebih kecil dari harga minimum.', maxInput);
    }
    if (!form.querySelector('input[name="keperluan"]:checked')) {
      fail('keperluan', 'Pilih salah satu keperluan.', form.querySelector('input[name="keperluan"]'));
    }
    return first;
  }

  [minInput, maxInput].forEach(function (input) {
    input.addEventListener('input', function () {
      var formatted = format(input.value);
      if (input.value !== formatted) { input.value = formatted; }
      setError(input.name, '');
    });
  });

  Array.prototype.forEach.call(form.querySelectorAll('input[name="keperluan"]'), function (radio) {
    radio.addEventListener('change', function () { setError('keperluan', ''); });
  });

  form.addEventListener('submit', function (event) {
    var invalid = validate();
    if (invalid) {
      event.preventDefault();
      invalid.focus();
      return;
    }
    if (button) {
      button.disabled = true;
      button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>' + (button.getAttribute('data-loading-text') || 'Memproses...');
    }
  });

  // Tombol kembali pada peramban memulihkan halaman dari cache: kembalikan tombol.
  window.addEventListener('pageshow', function () {
    if (button) { button.disabled = false; button.innerHTML = buttonHtml; }
  });
})();