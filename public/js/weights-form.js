/* Total bobot manual langsung terlihat. Validasi resmi tetap di server. */
(function () {
  'use strict';

  var form = document.getElementById('weights-form');
  if (!form) return;

  var output = document.getElementById('weights-total');
  var note = document.getElementById('weights-total-note');

  function render() {
    var total = 0;
    form.querySelectorAll('[data-weight-input]').forEach(function (input) {
      var value = parseFloat(String(input.value).replace(',', '.'));
      if (!isNaN(value)) total += value;
    });

    var ok = Math.abs(total - 1) <= 0.0001;
    output.textContent = total.toFixed(6).replace('.', ',');
    output.classList.toggle('is-ok', ok);
    output.classList.toggle('is-off', !ok);
    note.textContent = ok ? 'Total sudah 1.' : 'Total harus 1. Gunakan Normalisasi untuk menyesuaikan proporsi.';
  }

  form.addEventListener('input', render);
  render();
})();