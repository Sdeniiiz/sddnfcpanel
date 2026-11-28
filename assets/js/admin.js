/**
 * NFC PANEL - Yonetim Paneli Etkilesimleri (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    // Mobil Sidebar Ac/Kapa
    const mobileBtn = document.getElementById('btnMobileMenu');
    const sidebar = document.querySelector('.admin-sidebar');
    if (mobileBtn && sidebar) {
        mobileBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });

        // Sidebar disina tiklandiginda kapat
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !mobileBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // Guvenli Silme / Onay Istegi
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', (e) => {
            const message = el.getAttribute('data-confirm') || 'Bu işlemi gerçekleştirmek istediğinize emin misiniz?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Otomatik Kapanan Bildirimler
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });
});

// Modal Kontrol Fonksiyonlari
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('active');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('active');
}
