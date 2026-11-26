// Interaksi shell: tema, sidebar mobile, popover, modal, dan alert.

const sidebar = document.getElementById('sidebar');
const backdrop = document.querySelector('.sidebar-backdrop');

function setSidebar(open) {
    sidebar?.classList.toggle('open', open);
    if (backdrop) backdrop.hidden = !open;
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

// Modal yang harus terbuka lagi setelah validasi gagal (atribut data-buka dari server).
document.querySelectorAll('dialog[data-buka]').forEach((dialog) => dialog.showModal());
