/**
 * Login lamp: the first pull of the cord switches the light on and shows the login card, the next pulls
 * change the light's colour, and the pull after the last colour switches it off. A page that comes back
 * with an error or status message starts with the light on.
 *
 * The colours come from the site palette: orange-400, amber-300, primary-300 (green) and sand-100.
 */
const colours = [
    ['#fb923c', 'rgba(251, 146, 60, 0.35)'],
    ['#fcd34d', 'rgba(252, 211, 77, 0.32)'],
    ['#8cbba5', 'rgba(140, 187, 165, 0.35)'],
    ['#f6f1e6', 'rgba(246, 241, 230, 0.28)'],
];

function initLampLogin() {
    const page = document.querySelector('[data-lamp]');

    if (!page) {
        return;
    }

    const cord = page.querySelector('[data-lamp-cord]');
    let step = page.hasAttribute('data-lamp-on') ? 0 : -1;

    const show = () => {
        const on = step >= 0;

        page.classList.toggle('is-on', on);
        cord.setAttribute('aria-pressed', on ? 'true' : 'false');

        if (on) {
            page.style.setProperty('--lamp', colours[step][0]);
            page.style.setProperty('--lamp-soft', colours[step][1]);
        }

        const label = !on ? cord.dataset.labelOn : step === colours.length - 1 ? cord.dataset.labelOff : cord.dataset.labelNext;
        cord.setAttribute('aria-label', label);
    };

    const pull = () => {
        const wasOff = step < 0;
        step = step + 1 >= colours.length ? -1 : step + 1;
        show();

        if (wasOff) {
            setTimeout(() => page.querySelector('#login')?.focus({ preventScroll: true }), 350);
        }
    };

    // A click (or Enter / Space on the button) gives a short tug.
    let dragged = false;

    cord.addEventListener('click', () => {
        if (dragged) {
            dragged = false;
            return;
        }

        pull();
        cord.classList.remove('is-pulled');
        void cord.offsetWidth;
        cord.classList.add('is-pulled');
        setTimeout(() => cord.classList.remove('is-pulled'), 250);
    });

    // Holding the cord and drawing it down stretches it; letting go far enough switches the light,
    // and either way the cord springs back.
    const enough = 40;
    const furthest = 90;
    let startY = null;
    let stretch = 0;

    cord.addEventListener('pointerdown', (event) => {
        startY = event.clientY;
        stretch = 0;
        cord.classList.add('is-dragging');

        try {
            cord.setPointerCapture(event.pointerId);
        } catch {
            // Without capture the drag still works while the pointer stays on the cord.
        }
    });

    cord.addEventListener('pointermove', (event) => {
        if (startY === null) {
            return;
        }

        stretch = Math.max(0, Math.min(furthest, event.clientY - startY));
        cord.style.setProperty('--pull', `${stretch}px`);
    });

    const letGo = () => {
        if (startY === null) {
            return;
        }

        startY = null;
        cord.classList.remove('is-dragging');
        cord.style.setProperty('--pull', '0px');

        // A real drag answers here, and the click that follows it is ignored.
        if (stretch > 6) {
            dragged = true;

            if (stretch >= enough) {
                pull();
            }
        }
    };

    cord.addEventListener('pointerup', letGo);
    cord.addEventListener('pointercancel', letGo);

    page.classList.add('is-ready');
    show();
}

document.addEventListener('DOMContentLoaded', initLampLogin);
