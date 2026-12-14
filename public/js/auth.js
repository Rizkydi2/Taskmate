/* TaskMate – interaksi halaman Masuk & Daftar (validasi sisi klien, tampil/sembunyi password, efek tombol, parallax) */
(function () {
  var form = document.querySelector('form');
  if (!form) return;

  var isReg = document.body.classList.contains('register');
  var btn = form.querySelector('.btn');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var PESAN = {
    email: 'Masukkan alamat email yang valid',
    phone: 'Masukkan nomor HP yang valid',
    passwordKosong: 'Masukkan password',
    passwordPendek: 'Minimal 8 karakter'
  };

  /* tautan dummy (href="#") tidak melompat ke atas halaman */
  document.querySelectorAll('a[href="#"]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); });
  });

  /* tampil / sembunyi password */
  document.querySelectorAll('.toggle').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = document.getElementById(b.dataset.target), show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.setAttribute('aria-pressed', show);
      b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
      i.focus();
    });
  });

  /* validasi sisi klien (server tetap memvalidasi ulang lewat Laravel) */
  var rules = {
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : PESAN.email; },
    phone: function (v) { return /^\+?[0-9\s-]{8,15}$/.test(v) ? '' : PESAN.phone; },
    password: function (v) {
      if (isReg) return v.length >= 8 ? '' : PESAN.passwordPendek;
      return v.length ? '' : PESAN.passwordKosong;
    }
  };

  function check(input) {
    var f = input.closest('.field'), msg = rules[input.id](input.value.trim());
    f.classList.toggle('invalid', !!msg);
    f.querySelector('.err').textContent = msg;
    return !msg;
  }

  var inputs = form.querySelectorAll('.field input');
  inputs.forEach(function (i) {
    i.addEventListener('input', function () { if (i.closest('.field').classList.contains('invalid')) check(i); });
    i.addEventListener('blur', function () { if (i.value) check(i); });
  });

  /* bila server mengembalikan galat, fokus ke kolom pertama yang salah */
  var salah = form.querySelector('.field.invalid input');
  if (salah) salah.focus();

  form.addEventListener('submit', function (e) {
    var first = null;
    inputs.forEach(function (i) {
      if (!check(i)) {
        var f = i.closest('.field'); f.classList.remove('shake'); void f.offsetWidth; f.classList.add('shake');
        if (!first) first = i;
      }
    });
    if (first) { e.preventDefault(); first.focus(); return; }
    btn.classList.add('loading');            // data valid: animasi muat, lalu form dikirim ke Laravel
  });

  /* ripple tombol */
  btn.addEventListener('pointerdown', function (e) {
    var r = btn.getBoundingClientRect(), d = Math.max(r.width, r.height) / 2, s = document.createElement('span');
    s.className = 'ripple';
    s.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
    btn.appendChild(s);
    s.addEventListener('animationend', function () { s.remove(); });
  });

  /* parallax ilustrasi mengikuti mouse (layout desktop) */
  var hero = document.querySelector('.hero'), arch = document.querySelector('.arch');
  var desk = window.matchMedia('(min-aspect-ratio: 6/5) and (hover: hover)');
  if (!reduce && hero && arch) {
    window.addEventListener('pointermove', function (e) {
      if (!desk.matches || e.pointerType === 'touch') return;
      var x = (e.clientX / innerWidth - .5) * 2, y = (e.clientY / innerHeight - .5) * 2;
      hero.style.translate = (x * 14) + 'px ' + (y * 10) + 'px';
      arch.style.translate = (x * -8) + 'px 0';
    });
    document.addEventListener('pointerleave', function () { hero.style.translate = ''; arch.style.translate = ''; });
  }
})();