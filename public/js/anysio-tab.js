/**
 * Anysio's logo tab on the left of every website (resources/sites/partials/anysio-tab.php).
 * Opening and closing by click is plain <details>; this only slides the logo out while the visitor scrolls.
 */
(() => {
    const HIDE_AFTER_MS = 900;
    const tab = document.querySelector('.anysio-tab');
    if (!tab) return;

    let timer;
    const hide = () => {
        clearTimeout(timer);
        tab.classList.remove('is-out');
    };

    addEventListener('scroll', () => {
        tab.classList.add('is-out');
        clearTimeout(timer);
        timer = setTimeout(hide, HIDE_AFTER_MS);
    }, { passive: true });

    // Closed by the visitor: go back to the edge at once, even just after scrolling.
    tab.addEventListener('toggle', () => { if (!tab.open) hide(); });
    addEventListener('keydown', (event) => { if (event.key === 'Escape') tab.open = false; });
})();
