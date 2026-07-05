// GSAP Animations Engine for SurveyFlow

document.addEventListener('DOMContentLoaded', () => {
    if (typeof gsap === 'undefined') return;

    // Register ScrollTrigger if available
    if (typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);
    }

    // 1. Login/Register page entrance animation
    const authForm = document.querySelector('.auth-form-container');
    if (authForm) {
        gsap.timeline()
            .from('.auth-logo-animate', { scale: 0.5, opacity: 0, duration: 0.7, ease: 'back.out(1.7)' })
            .from('.auth-form-field:not(.btn-gradient)', { y: 30, opacity: 0, stagger: 0.08, duration: 0.5, ease: 'power3.out' }, '-=0.3')
            .from('.btn-gradient', { scale: 0.9, opacity: 0, duration: 0.4 }, '-=0.1');
    }

    // 2. Card Scroll Reveal (ScrollTrigger based)
    if (typeof ScrollTrigger !== 'undefined') {
        const cards = gsap.utils.toArray('.glass-card-reveal');
        cards.forEach(card => {
            gsap.from(card, {
                scrollTrigger: {
                    trigger: card,
                    start: 'top 88%',
                    toggleActions: 'play none none none'
                },
                y: 35,
                opacity: 0,
                duration: 0.6,
                ease: 'power3.out'
            });
        });
    }

    // 3. Button Magnetic Effect
    const magneticBtns = document.querySelectorAll('.btn-magnetic');
    magneticBtns.forEach(btn => {
        btn.addEventListener('mousemove', (e) => {
            const rect = btn.getBoundingClientRect();
            const x = e.clientX - rect.left - rect.width / 2;
            const y = e.clientY - rect.top - rect.height / 2;
            
            gsap.to(btn, {
                x: x * 0.35,
                y: y * 0.35,
                duration: 0.3,
                ease: 'power2.out'
            });
        });
        
        btn.addEventListener('mouseleave', () => {
            gsap.to(btn, {
                x: 0,
                y: 0,
                duration: 0.5,
                ease: 'elastic.out(1.1, 0.4)'
            });
        });
    });
});

// Global helpers that pages can invoke explicitly
function animateCounter(el, target) {
    if (!el) return;
    if (typeof gsap === 'undefined') {
        el.textContent = Number(target).toLocaleString();
        return;
    }
    gsap.to({ val: 0 }, {
        val: target,
        duration: 1.8,
        ease: 'power2.out',
        onUpdate: function() {
            el.textContent = Math.round(this.targets()[0].val).toLocaleString();
        }
    });
}

function animatePollBar(el, percent) {
    if (!el) return;
    if (typeof gsap === 'undefined') {
        el.style.width = percent + '%';
        return;
    }
    gsap.to(el, {
        width: percent + '%',
        duration: 1.2,
        ease: 'elastic.out(1.1, 0.6)'
    });
}
