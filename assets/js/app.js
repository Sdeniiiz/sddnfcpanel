/**
 * NFC PANEL - Ziyaretci ve Mobil Kart Etkilesimleri (Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    // SSS Accordion Etkilesimi
    const faqQuestions = document.querySelectorAll('.faq-question');
    faqQuestions.forEach(question => {
        question.addEventListener('click', () => {
            const answer = question.nextElementSibling;
            const isOpen = answer.style.display === 'block';
            
            // Digerlerini kapat
            document.querySelectorAll('.faq-answer').forEach(a => a.style.display = 'none');
            
            if (!isOpen) {
                answer.style.display = 'block';
            }
        });
    });

    // Sayfa ici puruzsuz kaydirma (Smooth Scroll)
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                e.preventDefault();
                targetEl.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // Mobil kart paylasim butonu
    const shareBtn = document.getElementById('btnShareCard');
    if (shareBtn && navigator.share) {
        shareBtn.addEventListener('click', async () => {
            try {
                await navigator.share({
                    title: document.title,
                    url: window.location.href
                });
            } catch (err) {
                // Kullanici paylasimi iptal etti
            }
        });
    }
});
