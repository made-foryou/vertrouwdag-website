/*
 * Submenu: the toggle beside a menu item with pages under it opens and closes its submenu (div.nav-sub).
 *
 * On a wide screen the stylesheet also drops the submenu down on hover; the toggle opens it for a click, a touch or
 * the keyboard, and focus in the submenu keeps it open. In the mobile menu only the toggle folds it open. The toggle
 * keeps aria-expanded up to date; its label stays the same.
 *
 * An open submenu closes on a click outside it, when the focus moves on past it, when the pointer leaves it on a wide
 * screen, and on Escape, which puts the focus back on the toggle and leaves the mobile menu around it open.
 */
const wideScreen = window.matchMedia('(min-width: 1041px)');

export default function submenu() {
    document.querySelectorAll('.nav-sub').forEach((item) => {
        const toggle = item.querySelector('.nav-sub__btn');

        if (!toggle) {
            return;
        }

        const isOpen = () => item.classList.contains('is-open');

        const setOpen = (open) => {
            item.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', String(open));
        };

        toggle.addEventListener('click', () => {
            setOpen(!isOpen());
        });

        document.addEventListener('click', (event) => {
            if (isOpen() && !item.contains(event.target)) {
                setOpen(false);
            }
        });

        item.addEventListener('focusout', (event) => {
            if (isOpen() && event.relatedTarget !== null && !item.contains(event.relatedTarget)) {
                setOpen(false);
            }
        });

        item.addEventListener('mouseleave', () => {
            if (isOpen() && wideScreen.matches) {
                setOpen(false);
            }
        });

        item.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen()) {
                event.stopPropagation();
                setOpen(false);
                toggle.focus();
            }
        });
    });
}
