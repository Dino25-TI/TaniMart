(() => {
    'use strict';
    function init() {
        if (document.documentElement.dataset.tmInteractions) return;
        document.documentElement.dataset.tmInteractions = 'ready';
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const main = document.querySelector('main,[role="main"]');
        if (main && !document.querySelector('.admin-skip,.tm-skip-link')) {
            if (!main.id) main.id = 'tm-main-content';
            if (!main.hasAttribute('tabindex')) main.setAttribute('tabindex', '-1');
            const skip = document.createElement('a');
            skip.href = '#' + main.id;
            skip.className = 'tm-skip-link';
            skip.textContent = 'Langsung ke konten';
            skip.addEventListener('click', () => main.focus({ preventScroll: true }));
            document.body.prepend(skip);
        }
        document.querySelectorAll('.alert-error,.site-toast-error,.notice-error').forEach(element => element.setAttribute('role','alert'));
        document.querySelectorAll('button, .btn, .action, .tm-more-btn, .tm-detail-btn').forEach(control => control.classList.add('tm-ui-control'));

        const pending = new Map();
        function restorePending() {
            pending.forEach((previous, form) => {
                form.removeAttribute('aria-busy');
                previous.button.classList.remove('is-ui-pending');
                previous.label === null ? previous.button.removeAttribute('aria-label') : previous.button.setAttribute('aria-label', previous.label);
                previous.status.remove();
            });
            pending.clear();
        }
        // Feedback saja: tidak mengganti request, menonaktifkan submitter, atau mengirim AJAX baru.
        document.addEventListener('submit', event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            const action = new URL(form.action, location.href);
            if (action.origin !== location.origin || !/^\/(?:login|register|password(?:\/[^/]+)*|keranjang\/tambah\/\d+)\/?$/.test(action.pathname)) return;
            const button = event.submitter || form.querySelector('button[type="submit"]');
            if (!button) return;
            queueMicrotask(() => {
                if (event.defaultPrevented || pending.has(form)) return;
                const status = document.createElement('span');
                status.className = 'tm-ui-status';
                status.setAttribute('role', 'status');
                status.textContent = action.pathname.includes('/keranjang/') ? 'Menambahkan produk ke keranjang…' : 'Permintaan sedang diproses…';
                pending.set(form, { button, label: button.getAttribute('aria-label'), status });
                form.setAttribute('aria-busy', 'true');
                button.classList.add('is-ui-pending');
                button.setAttribute('aria-label', status.textContent);
                form.append(status);
            });
        });
        window.addEventListener('pageshow', restorePending);

        const imageObserver = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
            entries.forEach(entry => entry.target.classList.toggle('is-ui-near', entry.isIntersecting));
        }, { rootMargin: '100px' }) : null;
        document.querySelectorAll('.product-image img').forEach(img => {
            const wrapper = img.closest('.product-image');
            const settle = failed => {
                wrapper.classList.remove('tm-ui-image-loading', 'is-ui-near');
                imageObserver?.unobserve(wrapper);
                if (failed && !wrapper.querySelector('.tm-ui-image-fallback')) {
                    img.hidden = true;
                    const fallback = document.createElement('span');
                    fallback.className = 'tm-ui-image-fallback';
                    fallback.textContent = img.alt ? 'Gambar ' + img.alt + ' belum tersedia' : 'Gambar produk belum tersedia';
                    wrapper.append(fallback);
                }
            };
            if (img.complete) { settle(img.naturalWidth === 0); return; }
            wrapper.classList.add('tm-ui-image-loading');
            if (imageObserver) imageObserver.observe(wrapper); else wrapper.classList.add('is-ui-near');
            img.addEventListener('load', () => settle(false), { once: true });
            img.addEventListener('error', () => settle(true), { once: true });
        });

        const revealElements = document.querySelectorAll('.tm-stitch-home .hero-content, .tm-stitch-home .tm-hero-visual, .tm-stitch-home .category-card-link, .tm-stitch-home .product-heading');
        let revealObserver;
        if (!motion.matches && 'IntersectionObserver' in window) {
            revealObserver = new IntersectionObserver(entries => entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('tm-ui-revealing');
                entry.target.addEventListener('animationend', () => entry.target.classList.remove('tm-ui-revealing'), { once: true });
                revealObserver.unobserve(entry.target);
            }), { threshold: .12 });
            revealElements.forEach((element, index) => {
                element.style.setProperty('--tm-reveal-delay', Math.min(index * 30, 150) + 'ms');
                revealObserver.observe(element);
            });
        }
        motion.addEventListener('change', event => {
            if (!event.matches) return;
            revealObserver?.disconnect();
            revealElements.forEach(element => element.classList.remove('tm-ui-revealing'));
        });

        const flash = document.getElementById('tm-ui-flash');
        if (flash && !document.querySelector('.site-toast')) {
            const toast = document.createElement('div');
            toast.className = 'tm-ui-toast';
            toast.setAttribute('role', 'status');
            const text = document.createElement('span');
            text.textContent = flash.content.textContent.trim();
            const close = document.createElement('button');
            close.type = 'button';
            close.textContent = '×';
            close.setAttribute('aria-label', 'Tutup notifikasi');
            close.addEventListener('click', () => toast.remove());
            toast.append(text, close);
            document.body.append(toast);
        }
        document.querySelectorAll('.site-toast-success').forEach(toast => toast.setAttribute('role', 'status'));
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true }); else init();
})();
