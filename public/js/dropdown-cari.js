/**
 * Dropdown dengan kotak cari di seluruh Sindikat.
 * Setiap <select> biasa (bukan multiple) yang pilihannya banyak otomatis diberi pencarian (TomSelect).
 * - Lewati: select yang sudah dipasang Choices / TomSelect / Select2 oleh halaman, atau diberi
 *   atribut data-no-search / class no-search.
 * - Select yang ditambahkan belakangan (baris baru, modal) ikut dipasang.
 * - Nilai yang diubah lewat skrip (select.value = ..., selectedIndex, isi opsi diganti, disabled,
 *   form.reset) ikut tampil, sehingga skrip halaman yang lama tetap jalan.
 * - Bila halaman memasang Choices / TomSelect sendiri pada select yang sudah dipasang di sini,
 *   pencarian otomatis dilepas dulu agar tidak dobel.
 */
(function () {
    'use strict';
    var MIN_OPSI = 8;
    if (!window.TomSelect || !window.HTMLSelectElement) return;
    var TS = window.TomSelect;
    var sedangSync = false;

    function lewati(sel) {
        if (!sel || sel.tagName !== 'SELECT' || sel.multiple || sel.tomselect || sel.size > 1) return true;
        if (sel.hasAttribute('data-no-search') || sel.classList.contains('no-search')) return true;
        if (sel.closest('.no-search, template')) return true;
        // Sudah dipasang pustaka lain
        if (sel.classList.contains('choices__input') || sel.closest('.choices')) return true;
        if (sel.classList.contains('select2-hidden-accessible') || sel.classList.contains('tomselected')) return true;
        return sel.options.length < MIN_OPSI;
    }

    function syncAman(sel) {
        if (!sel.tomselect || sedangSync) return;
        sedangSync = true;
        try { sel.tomselect.sync(); } catch (e) {} finally { sedangSync = false; }
    }

    function pasang(sel) {
        if (lewati(sel)) return;
        var kosong = sel.querySelector('option[value=""]');
        try {
            new TS(sel, {
                create: false,
                allowEmptyOption: true,
                maxOptions: null,
                placeholder: kosong ? kosong.textContent.trim() : 'Ketik untuk mencari...',
                // Urutan opsi tetap seperti aslinya; hasil cari menyorot yang cocok
                sortField: [{ field: '$order' }, { field: '$score' }],
                searchField: ['text'],
                dropdownParent: sel.closest('.modal') ? null : 'body',
                render: {
                    no_results: function () { return '<div class="no-results">Tidak ditemukan</div>'; }
                },
                onDropdownOpen: function () { this.control_input && this.control_input.setAttribute('placeholder', 'Ketik untuk mencari...'); }
            });
        } catch (e) { return; }
        // TomSelect menyalin class select ke pembungkusnya; class milik halaman (mis. .rc-ruangan) dibuang
        // agar querySelector('.x') di skrip halaman tetap menemukan <select> aslinya, bukan pembungkus.
        var ts = sel.tomselect, bawaan = /^(ts-|single$|multi$|plugin-|focus$|disabled$|required$|invalid$|has-|dropdown-active$|input-|full$|form-select|form-control)/;
        [ts.wrapper, ts.dropdown].forEach(function (el) {
            if (!el) return;
            [].slice.call(el.classList).forEach(function (c) { if (!bawaan.test(c)) el.classList.remove(c); });
        });
        // Isi opsi / status disabled diganti skrip halaman -> perbarui tampilan
        // (hanya bila benar-benar berubah, agar perubahan kecil oleh TomSelect sendiri tidak memicu ulang)
        var tanda = function () { return (sel.disabled ? 'x' : '') + [].map.call(sel.options, function (o) { return o.value + '\u0001' + o.text; }).join('\u0002'); };
        sel.__tandaCari = tanda();
        new MutationObserver(function () {
            var t = tanda();
            if (t === sel.__tandaCari) return;
            sel.__tandaCari = t;
            syncAman(sel);
        }).observe(sel, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['disabled'] });
    }

    function pasangSemua(root) {
        (root || document).querySelectorAll('select').forEach(pasang);
    }

    // select.value = x / select.selectedIndex = n dari skrip halaman -> tampilan ikut
    ['value', 'selectedIndex'].forEach(function (prop) {
        var d = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, prop);
        if (!d || !d.set) return;
        Object.defineProperty(HTMLSelectElement.prototype, prop, {
            configurable: true, enumerable: d.enumerable,
            get: d.get,
            set: function (v) { d.set.call(this, v); if (this.tomselect) syncAman(this); }
        });
    });
    document.addEventListener('reset', function (ev) {
        var f = ev.target;
        setTimeout(function () { f.querySelectorAll && f.querySelectorAll('select').forEach(syncAman); }, 0);
    }, true);

    // Halaman memasang Choices / TomSelect sendiri -> lepas pencarian otomatis dulu
    function bungkus(nama) {
        var Asli = window[nama];
        if (!Asli || Asli.__dibungkus) return;
        var Baru = function (target, opsi) {
            var els = typeof target === 'string' ? document.querySelectorAll(target) : [target];
            [].forEach.call(els, function (el) { if (el && el.tomselect && el.__cariOtomatis) { try { el.tomselect.destroy(); } catch (e) {} } });
            return new Asli(target, opsi);
        };
        Baru.prototype = Asli.prototype;
        Object.keys(Asli).forEach(function (k) { try { Baru[k] = Asli[k]; } catch (e) {} });
        Baru.__dibungkus = true;
        window[nama] = Baru;
    }

    function mulai() {
        bungkus('Choices');
        bungkus('TomSelect');
        var pasangAsli = pasang;
        pasang = function (sel) { var ada = !!sel.tomselect; pasangAsli(sel); if (!ada && sel.tomselect) sel.__cariOtomatis = true; };
        pasangSemua();
        // Select baru (baris tambahan, modal yang diisi belakangan) — beri jeda agar skrip halaman sempat memasang pustakanya sendiri
        var antre = null;
        new MutationObserver(function (list) {
            var ada = list.some(function (m) {
                return [].some.call(m.addedNodes, function (n) { return n.nodeType === 1 && (n.tagName === 'SELECT' || (n.querySelector && n.querySelector('select'))); });
            });
            if (!ada || antre) return;
            antre = setTimeout(function () { antre = null; pasangSemua(); }, 60);
        }).observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'complete') setTimeout(mulai, 0);
    else window.addEventListener('load', function () { setTimeout(mulai, 0); });
})();
