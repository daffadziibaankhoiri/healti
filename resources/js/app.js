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

// Modal yang harus terbuka lagi setelah validasi gagal (atribut data-buka dari server).
document.querySelectorAll('dialog[data-buka]').forEach((dialog) => dialog.showModal());
