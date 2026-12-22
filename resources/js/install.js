// "Install the app": Chrome and Edge offer a prompt; iPhones need Share → Add to Home Screen.
const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
let prompt = null;

const show = (selector, visible) => document.querySelectorAll(selector).forEach((el) => { el.hidden = !visible; });

export function initInstall() {
    if ('serviceWorker' in navigator && (window.location.protocol === 'https:' || ['localhost', '127.0.0.1'].includes(window.location.hostname))) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }

    if (standalone) {
        return;
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        prompt = event;
        show('[data-install]', true);
    });

    window.addEventListener('appinstalled', () => show('[data-install]', false));

    if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
        show('[data-install-ios]', true);
    }

    document.addEventListener('click', async (event) => {
        if (!event.target.closest('[data-install]') || !prompt) {
            return;
        }

        prompt.prompt();
        await prompt.userChoice;
        prompt = null;
        show('[data-install]', false);
    });
}
