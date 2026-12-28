/**
 * Behaviour for the admin panel and the member area. Nothing here runs unless
 * the page uses their shell (body.adm).
 */
const RAIL_KEY = 'admin-sidebar-rail';

function remember(value) {
    try {
        localStorage.setItem(RAIL_KEY, value ? '1' : '0');
    } catch (error) {
        // Storage can be blocked; the sidebar still works for this page view.
    }
}

/** Sidebar: icon rail on desktop (remembered), slide-in drawer on small screens. */
function adminShell() {
    return {
        drawer: false,
        rail: document.documentElement.classList.contains('adm-rail'),

        toggleRail() {
            this.rail = ! this.rail;
            document.documentElement.classList.toggle('adm-rail', this.rail);
            remember(this.rail);
        },

        openDrawer() {
            this.drawer = true;
            this.$nextTick(() => requestAnimationFrame(() => this.$refs.closeDrawer.focus()));
        },

        closeDrawer() {
            if (! this.drawer) return;
            this.drawer = false;
            this.$nextTick(() => this.$refs.menuButton.focus());
        },
    };
}

/**
 * Dropdown. The panel is position: fixed so a scrolling table can never clip
 * it, and it flips upwards when there is no room below.
 */
function adminMenu() {
    return {
        open: false,

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            this.open = true;
            this.$nextTick(() => {
                this.place();
                this.items()[0]?.focus();
            });
        },

        close(returnFocus = false) {
            if (! this.open) return;
            this.open = false;
            if (returnFocus) this.$refs.trigger.querySelector('button')?.focus();
        },

        place() {
            const trigger = this.$refs.trigger.getBoundingClientRect();
            const panel = this.$refs.panel;
            const below = trigger.bottom + 6;
            const fits = below + panel.offsetHeight <= window.innerHeight - 8;
            const top = fits ? below : Math.max(8, trigger.top - panel.offsetHeight - 6);
            const left = Math.min(trigger.right - panel.offsetWidth, window.innerWidth - panel.offsetWidth - 8);
            panel.style.top = `${top}px`;
            panel.style.left = `${Math.max(8, left)}px`;
        },

        items() {
            return [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled])')].filter((el) => el.offsetParent !== null || el.getClientRects().length);
        },

        move(step) {
            const items = this.items();
            const index = items.indexOf(document.activeElement);
            items[(index + step + items.length) % items.length]?.focus();
        },
    };
}

/** Any form with data-confirm asks first, in the shared dialog of the admin layout. */
function confirmForms() {
    const dialog = document.getElementById('admin-confirm');
    if (! dialog) return;

    const accept = dialog.querySelector('[data-accept]');
    let pending = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (! form.dataset?.confirm || form === pending) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        pending = form;
        dialog.querySelector('[data-title]').textContent = form.dataset.confirmTitle || dialog.dataset.title;
        dialog.querySelector('[data-body]').textContent = form.dataset.confirm;
        accept.querySelector('[data-label]').textContent = form.dataset.confirmButton || dialog.dataset.button;
        dialog.returnValue = '';
        dialog.showModal();
    }, true);

    accept.addEventListener('click', () => {
        const form = pending;
        dialog.close('accept');
        form?.requestSubmit();
    });

    dialog.addEventListener('close', () => {
        // Left set on accept: the form is on its way, so it must not ask again.
        if (dialog.returnValue !== 'accept') pending = null;
    });

    // Back button: a restored page must ask again.
    window.addEventListener('pageshow', () => { pending = null; });
}

/** Tooltip for controls marked data-tip, on hover and on keyboard focus. */
function tooltips() {
    const tip = document.getElementById('admin-tooltip');
    if (! tip) return;

    const hide = () => { tip.hidden = true; };
    const show = (target) => {
        // Sidebar links only need a tooltip while their text is hidden.
        const railOnly = target.hasAttribute('data-tip-rail');
        if (railOnly && ! (document.documentElement.classList.contains('adm-rail') && window.innerWidth >= 1024)) return;

        tip.textContent = target.dataset.tip;
        tip.hidden = false;
        const box = target.getBoundingClientRect();
        const top = railOnly ? box.top + (box.height - tip.offsetHeight) / 2 : box.bottom + 6;
        const left = railOnly ? box.right + 10 : box.left + (box.width - tip.offsetWidth) / 2;
        tip.style.top = `${top + tip.offsetHeight > window.innerHeight ? box.top - tip.offsetHeight - 6 : top}px`;
        tip.style.left = `${Math.max(8, Math.min(left, window.innerWidth - tip.offsetWidth - 8))}px`;
    };

    document.addEventListener('mouseover', (event) => {
        const target = event.target.closest?.('[data-tip]');
        target ? show(target) : hide();
    });
    document.addEventListener('focusin', (event) => {
        const target = event.target.closest?.('[data-tip]');
        target && target.matches(':focus-visible') ? show(target) : hide();
    });
    document.addEventListener('focusout', hide);
    document.addEventListener('click', hide);
    document.addEventListener('scroll', hide, true);
    document.addEventListener('keydown', (event) => event.key === 'Escape' && hide());
}

export default function registerAdmin(Alpine) {
    if (! document.body?.classList.contains('adm')) return;

    Alpine.data('adminShell', adminShell);
    Alpine.data('adminMenu', adminMenu);
    confirmForms();
    tooltips();
}
