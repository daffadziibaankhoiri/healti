// Interaksi shell: tema, sidebar mobile, popover, modal, dan alert.

const sidebar = document.getElementById('sidebar');
const backdrop = document.querySelector('.sidebar-backdrop');

function setSidebar(open) {
    sidebar?.classList.toggle('open', open);
    if (backdrop) backdrop.hidden = !open;
}

function nomoriBaris(daftar) {
    daftar.querySelectorAll('[data-nomor-baris]').forEach((nomor, index) => {
        nomor.textContent = String(index + 1);
    });
}

function closePopovers(except) {
    document.querySelectorAll('[data-toggle]').forEach((button) => {
        const target = document.getElementById(button.dataset.toggle);
        if (!target || target === except) return;
        target.hidden = true;
        button.setAttribute('aria-expanded', 'false');
    });
}

document.addEventListener('click', (event) => {
    const el = event.target instanceof Element ? event.target : null;
    if (!el) return;

    if (el.closest('[data-theme-toggle]')) {
        const dark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.setItem('healti-theme', dark ? 'dark' : 'light');
        } catch {
            // Storage diblokir: tema tetap berlaku sampai halaman dimuat ulang.
        }
        return;
    }

    const passwordToggle = el.closest('[data-password-toggle]');
    if (passwordToggle) {
        const input = passwordToggle.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(show));
        const [eye, eyeOff] = passwordToggle.querySelectorAll('svg');
        eye.toggleAttribute('hidden', show);
        eyeOff.toggleAttribute('hidden', !show);
        return;
    }

    if (el.closest('[data-sidebar-open]')) return setSidebar(true);
    if (el.closest('[data-sidebar-close]')) return setSidebar(false);

    const toggle = el.closest('[data-toggle]');
    if (toggle) {
        const target = document.getElementById(toggle.dataset.toggle);
        closePopovers(target);
        target.hidden = !target.hidden;
        toggle.setAttribute('aria-expanded', String(!target.hidden));
        return;
    }
    if (!el.closest('.profile-popover, .notification-popover')) closePopovers();

    // Baris batch di bawah baris obat (halaman Manajemen Obat).
    const expander = el.closest('[data-expand]');
    if (expander) {
        const target = document.getElementById(expander.dataset.expand);
        const open = target.hidden;
        target.hidden = !open;
        expander.setAttribute('aria-expanded', String(open));
        expander.setAttribute('aria-label', expander.getAttribute('aria-label').replace(open ? 'Tampilkan' : 'Sembunyikan', open ? 'Sembunyikan' : 'Tampilkan'));
        expander.closest('tr')?.classList.toggle('terbuka', open);
        return;
    }

    // Baris obat di pop-up Terima Barang Masuk: tambah dari <template>, hapus (minimal satu baris tersisa).
    const tambahBaris = el.closest('[data-tambah-baris]');
    if (tambahBaris) {
        const form = tambahBaris.closest('form');
        const daftar = form.querySelector('[data-daftar-baris]');
        const html = form.querySelector('[data-template-baris]').innerHTML.replaceAll('__i__', String(Date.now()));
        daftar.insertAdjacentHTML('beforeend', html);
        nomoriBaris(daftar);
        daftar.lastElementChild.querySelector('select')?.focus();
        return;
    }
    const hapusBaris = el.closest('[data-hapus-baris]');
    if (hapusBaris) {
        const daftar = hapusBaris.closest('[data-daftar-baris]');
        if (daftar.children.length > 1) {
            hapusBaris.closest('[data-baris]').remove();
            nomoriBaris(daftar);
        }
        return;
    }

    const opener = el.closest('[data-modal-open]');
    if (opener) return document.getElementById(opener.dataset.modalOpen)?.showModal();
    if (el.closest('[data-modal-close]')) return el.closest('dialog')?.close();
    // Klik di luar kotak dialog (area backdrop) menutup modal.
    if (el instanceof HTMLDialogElement) {
        const box = el.getBoundingClientRect();
        const inside = event.clientX >= box.left && event.clientX <= box.right && event.clientY >= box.top && event.clientY <= box.bottom;
        if (!inside) el.close();
        return;
    }

    if (el.closest('[data-alert-close]')) el.closest('.alert-live-region')?.remove();
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    closePopovers();
    setSidebar(false);
});

// Stock opname: selisih dihitung ulang saat stok fisik diketik (server tetap menghitung ulang saat simpan).
document.addEventListener('input', (event) => {
    const input = event.target instanceof HTMLInputElement && event.target.closest('[data-opname-fisik]');
    if (!input) return;
    const selisih = (Number(input.value) || 0) - Number(input.dataset.stok);
    const badge = input.closest('tr').querySelector('[data-selisih]');
    badge.textContent = selisih > 0 ? `+${selisih}` : String(selisih);
    badge.className = `selisih ${selisih > 0 ? 'selisih-naik' : selisih < 0 ? 'selisih-turun' : 'selisih-nihil'}`;
});

// Retur: supplier terisi otomatis dari batch yang dipilih.
document.addEventListener('change', (event) => {
    // Filter GET (mis. periode grafik dashboard) langsung dikirim saat pilihannya berubah.
    const otomatis = event.target instanceof Element && event.target.closest('[data-kirim-saat-berubah]');
    if (otomatis) return otomatis.form.requestSubmit();

    const select = event.target instanceof HTMLSelectElement && event.target.closest('[data-pilih-batch]');
    if (!select) return;
    select.form.querySelector('[data-supplier-batch]').value = select.selectedOptions[0]?.dataset.supplier ?? '';
});

// Kasir: keranjang di browser hanya untuk tampilan; server menghitung ulang harga, FEFO, dan stok saat simpan.
const kasirForm = document.querySelector('[data-kasir-form]');
if (kasirForm) {
    const keranjang = kasirForm.querySelector('[data-kasir-keranjang]');
    const bayar = kasirForm.querySelector('[data-kasir-bayar]');
    const rupiah = (nilai) => `Rp ${Math.round(nilai).toLocaleString('id-ID')}`;

    const hitung = () => {
        let total = 0;
        keranjang.querySelectorAll('[data-kasir-baris]').forEach((baris) => {
            total += Number(baris.dataset.harga) * (Number(baris.querySelector('[data-kasir-jumlah]').value) || 0);
        });
        const uang = Number(bayar.value) || 0;
        kasirForm.querySelector('[data-kasir-total]').textContent = rupiah(total);
        kasirForm.querySelector('[data-kasir-kembalian]').textContent = uang >= total ? rupiah(uang - total) : '-';
        kasirForm.querySelector('[data-kasir-kosong-keranjang]').hidden = keranjang.children.length > 0;
        kasirForm.querySelector('[data-kasir-simpan]').disabled = total === 0 || bayar.value === '' || uang < total;
    };

    const tambah = (tombol, jumlah = 1) => {
        const tolak = document.querySelector('[data-kasir-tolak]');
        if (tombol.dataset.kedaluwarsa === '1') {
            tolak.querySelector('[data-kasir-tolak-nama]').textContent = tombol.dataset.nama;
            tolak.hidden = false;
            return;
        }
        const id = tombol.dataset.kasirObat;
        let baris = keranjang.querySelector(`[data-kasir-baris][data-id="${id}"]`);
        if (!baris) {
            keranjang.append(kasirForm.querySelector('[data-kasir-template]').content.cloneNode(true));
            baris = keranjang.lastElementChild;
            Object.assign(baris.dataset, { id, harga: tombol.dataset.harga });
            baris.querySelectorAll('[data-isi]').forEach((el) => {
                el.textContent = el.dataset.isi === 'harga' ? rupiah(tombol.dataset.harga) : (el.dataset.awalan ?? '') + tombol.dataset[el.dataset.isi];
            });
            baris.querySelectorAll('button[aria-label]').forEach((el) => el.setAttribute('aria-label', `${el.getAttribute('aria-label')} ${tombol.dataset.nama}`));
            baris.querySelector('[data-kasir-jumlah]').setAttribute('aria-label', `Jumlah ${tombol.dataset.nama}`);
            const input = baris.querySelector('[data-kasir-jumlah]');
            Object.assign(input, { name: `items[${id}]`, max: tombol.dataset.stok, value: 0 });
        }
        const input = baris.querySelector('[data-kasir-jumlah]');
        input.value = Math.min(Number(input.value) + jumlah, Number(input.max));
        hitung();
    };

    document.addEventListener('click', (event) => {
        const el = event.target instanceof Element ? event.target : null;
        const obat = el?.closest('[data-kasir-obat]');
        if (obat) return tambah(obat);
        const ubah = el?.closest('[data-kasir-ubah]');
        if (ubah) {
            const baris = ubah.closest('[data-kasir-baris]');
            const input = baris.querySelector('[data-kasir-jumlah]');
            const jumlah = Number(input.value) + Number(ubah.dataset.kasirUbah);
            if (jumlah < 1) baris.remove();
            else input.value = Math.min(jumlah, Number(input.max));
            return hitung();
        }
        const hapus = el?.closest('[data-kasir-hapus]');
        if (hapus) {
            hapus.closest('[data-kasir-baris]').remove();
            return hitung();
        }
        if (el?.closest('[data-kasir-tolak-tutup]')) document.querySelector('[data-kasir-tolak]').hidden = true;
    });

    document.addEventListener('input', (event) => {
        if (event.target.matches?.('[data-kasir-cari]')) {
            const kata = event.target.value.trim().toLowerCase();
            let ada = 0;
            document.querySelectorAll('[data-kasir-obat]').forEach((tombol) => {
                tombol.hidden = !tombol.dataset.cari.includes(kata);
                ada += tombol.hidden ? 0 : 1;
            });
            document.querySelector('[data-kasir-kosong]').hidden = ada > 0;
        }
        // Jumlah yang diketik melebihi stok dipotong ke stok, supaya total tidak menampilkan angka yang mustahil.
        if (event.target.matches?.('[data-kasir-jumlah]') && Number(event.target.value) > Number(event.target.max)) {
            event.target.value = event.target.max;
        }
        if (event.target.matches?.('[data-kasir-jumlah], [data-kasir-bayar]')) hitung();
    });

    // Isi keranjang lagi setelah validasi server gagal.
    Object.entries(JSON.parse(kasirForm.dataset.keranjangAwal || '{}')).forEach(([id, jumlah]) => {
        const tombol = document.querySelector(`[data-kasir-obat="${id}"]`);
        if (tombol) tambah(tombol, jumlah);
    });
    hitung();
}

// Modal yang harus terbuka lagi setelah validasi gagal (atribut data-buka dari server).
document.querySelectorAll('dialog[data-buka]').forEach((dialog) => dialog.showModal());
