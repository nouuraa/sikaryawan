(function () {
  'use strict';

  // Menu akun (ikon user di kanan atas)
  var btn = document.getElementById('userBtn');
  var menu = document.getElementById('userMenu');
  if (btn && menu) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = menu.hasAttribute('hidden');
      if (open) { menu.removeAttribute('hidden'); } else { menu.setAttribute('hidden', ''); }
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!menu.contains(e.target)) { menu.setAttribute('hidden', ''); btn.setAttribute('aria-expanded', 'false'); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { menu.setAttribute('hidden', ''); btn.setAttribute('aria-expanded', 'false'); }
    });
  }

  // Tampil/sembunyi password
  document.querySelectorAll('[data-toggle-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = document.querySelector(b.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.querySelector('.eye-on').hidden = show;
      b.querySelector('.eye-off').hidden = !show;
    });
  });

  // Keterangan wajib untuk status selain WFH/WFC
  var jenis = document.getElementById('jenis_id');
  var ket = document.getElementById('keterangan');
  var tanda = document.getElementById('ketWajib');
  if (jenis && ket && tanda) {
    var update = function () {
      var wajib = jenis.options[jenis.selectedIndex].getAttribute('data-wajib') === '1';
      tanda.hidden = !wajib;
      ket.required = wajib;
    };
    jenis.addEventListener('change', update);
    update();
  }

  // Cegah klik ganda saat mengirim formulir
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
      var s = f.querySelector('button[type=submit]:not([name])');
      if (s) { setTimeout(function () { s.disabled = true; }, 0); }
    });
  });
})();
