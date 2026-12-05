(function () {
  'use strict';
  var rp = function (n) {
    return (n < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(n)).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  };

  document.querySelectorAll('[data-toggle-nav]').forEach(function (el) {
    el.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
  });

  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); }
  });

  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  var form = document.getElementById('trx-form');
  if (!form) { return; }

  var minQty = parseInt(form.dataset.minQty, 10) || 0;
  var dpThreshold = parseInt(form.dataset.dpThreshold, 10) || 0;
  var itemsBox = document.getElementById('items');
  var tpl = document.getElementById('row-tpl');
  var $ = function (s) { return form.querySelector(s); };

  function tipe() {
    var r = form.querySelector('input[name=tipe_transaksi]:checked');
    return r ? r.value : 'Harian';
  }

  function recalc() {
    var qty = 0, total = 0;
    itemsBox.querySelectorAll('[data-row]').forEach(function (row) {
      var opt = row.querySelector('[data-menu]').selectedOptions[0];
      var harga = opt && opt.dataset.harga ? parseInt(opt.dataset.harga, 10) : 0;
      var q = Math.max(0, parseInt(row.querySelector('[data-qty]').value, 10) || 0);
      var sub = harga * q;
      row.querySelector('[data-sub]').textContent = rp(sub);
      if (harga) { qty += q; total += sub; }
    });

    var po = tipe() === 'PO';
    document.body.dataset.tipe = po ? 'PO' : 'Harian';
    var lbl = form.querySelector('[data-label-tgl]');
    if (lbl) { lbl.textContent = po ? 'Tanggal pengambilan' : 'Tanggal'; }

    var antar = po ? Math.max(0, parseInt($('[data-antar]').value, 10) || 0) : 0;
    var dp = po ? Math.max(0, parseInt($('[data-dp]').value, 10) || 0) : 0;
    var grand = total + antar;
    var sisa = Math.max(0, grand - dp);

    $('[data-out-qty]').textContent = qty + ' pcs';
    $('[data-out-total]').textContent = rp(total);
    $('[data-out-grand]').textContent = rp(grand);
    $('[data-out-sisa]').textContent = rp(sisa);
    $('[data-sisa-row]').classList.toggle('sum-warn', sisa > 0);

    var rq = $('[data-rule-qty]'), rd = $('[data-rule-dp]');
    rq.className = qty >= minQty ? 'ok' : 'bad';
    var needDp = grand > dpThreshold;
    rd.className = !needDp ? 'ok' : (dp > 0 ? 'ok' : 'bad');
    rd.textContent = needDp
      ? 'Total di atas ' + rp(dpThreshold) + ': DP wajib' + (dp > 0 ? ' (terisi)' : ' diisi')
      : 'DP tidak wajib (total ≤ ' + rp(dpThreshold) + ')';
  }

  function addRow() {
    itemsBox.appendChild(document.importNode(tpl.content, true));
    recalc();
  }

  var ubahMin = $('[data-ubah-min]');
  ubahMin.addEventListener('click', function () {
    var nilai = window.prompt('Minimal PO (pcs):', minQty);
    if (nilai === null) { return; }
    $('[name=po_min_baru]').value = nilai.trim();
    form.action = ubahMin.dataset.ubahMin;
    form.submit();
  });

  form.addEventListener('input', recalc);
  form.addEventListener('change', recalc);
  form.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add-row]');
    var del = e.target.closest('[data-del-row]');
    if (add) { addRow(); }
    if (del) {
      var rows = itemsBox.querySelectorAll('[data-row]');
      if (rows.length > 1) { del.closest('[data-row]').remove(); }
      else { rows[0].querySelector('[data-menu]').value = ''; rows[0].querySelector('[data-qty]').value = 1; }
      recalc();
    }
  });

  form.addEventListener('submit', function (e) {
    var po = tipe() === 'PO';
    form.querySelector('[name=jam_ambil]').required = po;
    form.querySelector('[name=id_pelanggan]').required = false;
    if (po && form.querySelector('[name=id_pelanggan]').value === '0') {
      e.preventDefault();
      alert('Pesanan PO wajib memilih pelanggan.');
    }
  });

  recalc();
})();
