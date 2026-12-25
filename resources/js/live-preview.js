/**
 * Live preview for the website editor.
 *
 * As the customer types, the editor form is posted to the preview endpoint (nothing is saved) and the
 * returned page replaces the one in the preview frame. The frame keeps its own address and its strict
 * Content-Security-Policy, and it is sandboxed without scripts, so the page only ever shows.
 *
 * Markup: <form data-live-preview="<frame id>" data-live-preview-url="<url>"> and <iframe id="<frame id>">.
 */
const DELAY_MS = 400;

export function initLivePreview(form) {
    const frame = document.getElementById(form.dataset.livePreview);
    const url = form.dataset.livePreviewUrl;
    if (!frame || !url) return;

    let timer = null;
    let controller = null;

    const setBusy = (busy) => form.dispatchEvent(new CustomEvent('live-preview', { bubbles: true, detail: { busy } }));

    async function refresh() {
        controller?.abort();
        controller = new AbortController();
        setBusy(true);
        try {
            const response = await fetch(url, {
                method: 'POST', // the form carries _method=PUT and its CSRF token
                body: new FormData(form),
                headers: { Accept: 'text/html' },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if (!response.ok) return; // keep showing the last good preview
            show(await response.text());
        } catch (error) {
            if (error.name !== 'AbortError') console.warn('Live preview failed', error);
        } finally {
            setBusy(false);
        }
    }

    function show(html) {
        const doc = frame.contentDocument;
        if (!doc?.documentElement) return;
        const next = new DOMParser().parseFromString(html, 'text/html').documentElement; // parsed scripts stay inert
        const { scrollX, scrollY } = frame.contentWindow;
        doc.documentElement.replaceWith(doc.importNode(next, true));
        frame.contentWindow.scrollTo(scrollX, scrollY);
        window.dispatchEvent(new CustomEvent('live-preview-updated'));
    }

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, DELAY_MS);
    };

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);
    // Adding or removing a row in a list changes the form without an input event.
    new MutationObserver(schedule).observe(form, { childList: true, subtree: true });
}

export function initLivePreviews(root = document) {
    root.querySelectorAll('form[data-live-preview]').forEach(initLivePreview);
}
