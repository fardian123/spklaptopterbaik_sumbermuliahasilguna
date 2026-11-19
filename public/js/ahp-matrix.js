/* Segitiga bawah matriks AHP otomatis menampilkan kebalikan dari pilihan segitiga atas. */
(function () {
  'use strict';

  function reciprocal(label) {
    if (label === '1') return '1';
    if (label.indexOf('/') > -1) return label.split('/')[1];
    return '1/' + label;
  }

  document.querySelectorAll('[data-ahp-select]').forEach(function (select) {
    var cell = document.querySelector('[data-ahp-cell="' + select.getAttribute('data-ahp-target') + '"]');
    function update() { if (cell) cell.textContent = reciprocal(select.value); }
    select.addEventListener('change', update);
    update();
  });
})();