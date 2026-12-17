/**
 * Small pieces of motion that CSS cannot do alone. Everything here is extra: the
 * page is complete and correct before any of it runs.
 */

const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

/** Run amounts up to their value once, when they first come into view. */
export function initCounters() {
    if (calm.matches || document.hidden || !('IntersectionObserver' in window)) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
            observer.unobserve(target);
            count(target);
        });
    });

    document.querySelectorAll('[data-count]').forEach((element) => {
        if (Number(element.dataset.count) !== 0) {
            observer.observe(element);
        }
    });
}

function count(element) {
    const target = Number(element.dataset.count);
    const final = element.innerHTML;
    const [text, paise] = [element.firstChild, element.lastElementChild];
    const prefix = text.textContent.replace(/[\d,]+$/, '');
    const duration = 900;
    const start = performance.now();

    // Screen readers get the real amount, not a stream of numbers
    element.setAttribute('aria-label', element.textContent);
    element.style.fontVariantNumeric = 'tabular-nums';

    const finish = () => {
        element.innerHTML = final;
        element.style.fontVariantNumeric = '';
        element.removeAttribute('aria-label');
    };

    const step = (now) => {
        const progress = Math.min(1, (now - start) / duration);

        if (progress === 1) {
            return;
        }

        const value = Math.abs(target) * (1 - (1 - progress) ** 4);
        text.textContent = prefix + Math.floor(value / 100).toLocaleString('en-IN');

        if (paise) {
            paise.textContent = `.${String(Math.floor(value % 100)).padStart(2, '0')}`;
        }

        requestAnimationFrame(step);
    };

    requestAnimationFrame(step);
    // A timer, because frames stop in a background tab and a half-counted amount
    // must never be left on screen
    setTimeout(finish, duration);
}

/** Thin progress line when the next page takes a moment. */
export function initProgress() {
    const bar = document.getElementById('page-progress');

    if (!bar) {
        return;
    }

    let timer;
    const start = () => {
        clearTimeout(timer);
        timer = setTimeout(() => bar.classList.add('is-on'), 120);
    };
    const stop = () => {
        clearTimeout(timer);
        bar.classList.remove('is-on');
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || link.target === '_blank') {
            return;
        }

        const url = new URL(link.href, location.href);
        const staysHere = url.pathname === location.pathname && url.search === location.search;

        // Downloads never replace the page, so the line would hang forever
        if (url.origin === location.origin && !staysHere && !/export/.test(url.pathname)) {
            start();
        }
    });

    document.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) {
            start();
        }
    });

    window.addEventListener('pageshow', stop);
    window.addEventListener('pagehide', stop);
}

/** Keep a scrolled list where it was while moving between its entries. */
export function initScrollMemory() {
    document.querySelectorAll('[data-keep-scroll]').forEach((element) => {
        const key = `scroll:${element.dataset.keepScroll}`;
        element.scrollTop = Number(sessionStorage.getItem(key) ?? 0);

        const current = element.querySelector('[aria-current]');

        if (current) {
            const [box, row] = [element.getBoundingClientRect(), current.getBoundingClientRect()];

            if (row.top < box.top || row.bottom > box.bottom) {
                element.scrollTop += row.top - box.top - box.height / 3;
            }
        }

        element.addEventListener('scroll', () => sessionStorage.setItem(key, element.scrollTop), { passive: true });
    });
}
