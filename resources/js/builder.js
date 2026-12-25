/**
 * The website editor (resources/views/sites/edit.blade.php): sections, look and business details in one
 * Alpine component. The document is kept as JSON, posted to the live preview as it changes and saved as JSON.
 * The server (Builder\PageSchema) checks everything again, so nothing here is trusted.
 */
const clone = (value) => JSON.parse(JSON.stringify(value));
const ID_CHARS = 'abcdefghijklmnopqrstuvwxyz0123456789';

export default function siteBuilder() {
    return {
        cfg: null,
        name: '',
        doc: { theme: {}, settings: {}, sections: [] },
        tab: 'page',
        selected: null,
        dirty: false,
        saving: false,
        errors: {},
        media: [],
        uploading: false,
        uploadError: '',
        picker: null,
        iconTarget: null,
        pendingDelete: null,
        dragFrom: null,
        sampleFields: [],
        hasUnpublished: false,
        quiet: false,

        init() {
            this.cfg = JSON.parse(document.getElementById('builder-config').textContent);
            this.name = this.cfg.name;
            this.doc = this.cfg.page;
            this.media = this.cfg.media;
            this.sampleFields = this.cfg.sampleFields;
            this.hasUnpublished = this.cfg.hasUnpublished;
            this.tab = this.cfg.tab ?? 'page';
            this.form = document.getElementById('builder-form');

            const changed = () => {
                if (this.quiet) return;
                this.dirty = true;
                this.syncForm();
            };
            this.$watch('doc', changed, { deep: true });
            this.$watch('name', changed);
            this.syncForm(false);

            window.addEventListener('beforeunload', (e) => {
                if (this.dirty) e.preventDefault();
            });
            window.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    this.save();
                }
            });
            const frame = document.getElementById('site-preview');
            frame?.addEventListener('load', () => this.hookFrame());
            window.addEventListener('live-preview-updated', () => this.hookFrame());
        },

        // ----- document <-> preview form -----
        syncForm(notify = true) {
            if (!this.form) return;
            this.form.elements.page.value = JSON.stringify(this.doc);
            this.form.elements.name.value = this.name;
            if (notify) this.form.dispatchEvent(new Event('input', { bubbles: true }));
        },

        // ----- sections -----
        type(section) {
            return this.cfg.library.types[section.type] ?? { label: section.type, variants: {}, fields: {} };
        },
        summary(section) {
            const p = section.props ?? {};
            return p.title || p.eyebrow || p.caption || p.kicker || '';
        },
        select(id, scroll = true) {
            this.selected = this.selected === id ? null : id;
            this.tab = 'page';
            if (scroll && this.selected) this.scrollPreviewTo(this.selected);
            this.outlineSelected();
        },
        newId() {
            const taken = new Set(this.doc.sections.map((s) => s.id));
            let id;
            do {
                id = 's' + Array.from({ length: 7 }, () => ID_CHARS[Math.floor(Math.random() * ID_CHARS.length)]).join('');
            } while (taken.has(id));
            return id;
        },
        add(type) {
            if (this.doc.sections.length >= this.cfg.library.maxSections) return;
            const section = clone(this.cfg.library.types[type].blank);
            section.id = this.newId();
            const at = this.selected ? this.doc.sections.findIndex((s) => s.id === this.selected) + 1 : this.doc.sections.length;
            this.doc.sections.splice(at, 0, section);
            this.$dispatch('close-add-section');
            this.selected = section.id;
            this.$nextTick(() => document.getElementById('section-' + section.id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
        move(index, step) {
            const to = index + step;
            if (to < 0 || to >= this.doc.sections.length) return;
            const [section] = this.doc.sections.splice(index, 1);
            this.doc.sections.splice(to, 0, section);
        },
        dragStart(index) {
            this.dragFrom = index;
        },
        drop(index) {
            if (this.dragFrom === null || this.dragFrom === index) return;
            const [section] = this.doc.sections.splice(this.dragFrom, 1);
            this.doc.sections.splice(index, 0, section);
            this.dragFrom = null;
        },
        duplicate(index) {
            const copy = clone(this.doc.sections[index]);
            copy.id = this.newId();
            copy.menu = '';
            this.doc.sections.splice(index + 1, 0, copy);
            this.selected = copy.id;
        },
        askRemove(index) {
            this.pendingDelete = index;
            this.$dispatch('open-delete-section');
        },
        remove() {
            if (this.pendingDelete === null) return;
            const [gone] = this.doc.sections.splice(this.pendingDelete, 1);
            if (gone?.id === this.selected) this.selected = null;
            this.pendingDelete = null;
            this.$dispatch('close-delete-section');
        },

        // ----- buttons (actions) -----
        actionTargets() {
            const targets = [
                { value: '', label: 'Choose…' },
                { value: 'whatsapp', label: 'WhatsApp chat' },
                { value: 'call', label: 'Phone call' },
                { value: 'email', label: 'Email' },
            ];
            this.doc.sections.filter((s) => !s.hidden).forEach((s) => {
                targets.push({ value: '#' + s.id, label: 'Section: ' + (s.menu || this.summary(s) || this.type(s).label) });
            });
            targets.push({ value: 'link', label: 'A web link' });
            return targets;
        },
        actionKind(action) {
            if (!action) return '';
            return action.to?.startsWith('http') ? 'link' : action.to ?? '';
        },
        setActionKind(action, value) {
            action.to = value === 'link' ? 'https://' : value;
        },
        ensureAction(obj, key) {
            if (!obj[key] || typeof obj[key] !== 'object') obj[key] = { label: '', to: '' };
            return obj[key];
        },

        // ----- lists -----
        rows(obj, key) {
            if (!Array.isArray(obj[key])) obj[key] = [];
            return obj[key];
        },
        blankRow(field) {
            if (typeof field.item === 'string') return '';
            return Object.fromEntries(Object.entries(field.item).map(([k, t]) => [k, t === 'boolean' ? false : '']));
        },
        addRow(obj, key, field) {
            const list = this.rows(obj, key);
            if (list.length < (field.max_items ?? 10)) list.push(this.blankRow(field));
        },
        moveRow(list, index, step) {
            const to = index + step;
            if (to < 0 || to >= list.length) return;
            const [row] = list.splice(index, 1);
            list.splice(to, 0, row);
        },
        itemLabel(name) {
            return this.cfg.library.itemLabels[name] ?? name;
        },

        // ----- pictures -----
        pictureUrl(ref) {
            if (typeof ref !== 'string' || ref === '') return null;
            if (ref.startsWith('media:')) {
                const m = this.media.find((x) => x.ref === ref);
                return m ? m.url : null;
            }
            if (ref.startsWith('asset:')) return this.cfg.assetBase + ref.slice(6);
            return null;
        },
        openPicker(obj, key) {
            this.picker = { obj, key };
            this.uploadError = '';
            this.$dispatch('open-picture-picker');
        },
        choosePicture(ref) {
            if (this.picker) this.picker.obj[this.picker.key] = ref;
            this.picker = null;
            this.$dispatch('close-picture-picker');
        },
        async upload(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) return;
            this.uploading = true;
            this.uploadError = '';
            const body = new FormData();
            body.append('file', file);
            if (this.picker?.key === 'logo') body.append('purpose', 'logo');
            try {
                const res = await fetch(this.cfg.urls.upload, { method: 'POST', body, headers: this.headers(), credentials: 'same-origin' });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.uploadError = data.errors?.file?.[0] ?? data.message ?? 'The picture could not be uploaded.';
                    return;
                }
                this.media.unshift(data.media);
                if (this.picker) this.choosePicture(data.media.ref);
            } catch {
                this.uploadError = 'The picture could not be uploaded. Check your internet connection.';
            } finally {
                this.uploading = false;
            }
        },
        async deletePicture(item) {
            const res = await fetch(this.cfg.urls.media + '/' + item.id, { method: 'DELETE', headers: this.headers(), credentials: 'same-origin' });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                this.uploadError = data.message ?? 'The picture could not be deleted.';
                return;
            }
            this.media = this.media.filter((m) => m.id !== item.id);
        },

        // ----- icons -----
        openIcons(obj, key) {
            this.iconTarget = { obj, key };
            this.$dispatch('open-icon-picker');
        },
        chooseIcon(name) {
            if (this.iconTarget) this.iconTarget.obj[this.iconTarget.key] = name;
            this.iconTarget = null;
            this.$dispatch('close-icon-picker');
        },

        // ----- look -----
        colour(key) {
            return this.doc.theme[key] || this.cfg.colours[key] || '#1f4e79';
        },
        setColour(key, value) {
            this.doc.theme[key] = value;
        },
        resetColours() {
            this.doc.theme.primary = null;
            this.doc.theme.accent = null;
        },

        // ----- saving -----
        headers(json = false) {
            const h = { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content };
            if (json) h['Content-Type'] = 'application/json';
            return h;
        },
        error(path) {
            return this.errors[path]?.[0] ?? null;
        },
        errorsUnder(prefix) {
            return Object.keys(this.errors).some((k) => k.startsWith(prefix));
        },
        sectionErrors(index) {
            return this.errorsUnder('page.sections.' + index + '.');
        },
        toast(message, type = 'success') {
            window.dispatchEvent(new CustomEvent('session-status', { detail: { message, type } }));
        },
        async save() {
            if (this.saving || !this.cfg.canEdit) return;
            this.saving = true;
            try {
                const res = await fetch(this.cfg.urls.save, {
                    method: 'PUT',
                    headers: this.headers(true),
                    credentials: 'same-origin',
                    body: JSON.stringify({ name: this.name, page: this.doc }),
                });
                const data = await res.json().catch(() => ({}));
                if (res.status === 422) {
                    this.errors = data.errors ?? {};
                    const first = Object.keys(this.errors).find((k) => k.startsWith('page.sections.'));
                    if (first) this.selected = this.doc.sections[Number(first.split('.')[2])]?.id ?? this.selected;
                    else if (Object.keys(this.errors).some((k) => k.startsWith('page.settings') || k === 'name')) this.tab = 'business';
                    this.toast('Some fields need checking before saving.', 'error');
                    return;
                }
                if (!res.ok) {
                    this.toast(data.message ?? 'Saving failed. Please try again.', 'error');
                    return;
                }
                this.errors = {};
                this.quiet = true;
                this.doc = data.page;
                this.$nextTick(() => {
                    this.quiet = false;
                });
                this.dirty = false;
                this.hasUnpublished = data.has_unpublished_changes;
                this.sampleFields = data.sample_fields;
                this.syncForm(false);
                this.toast('Saved. Publish when you are ready for visitors to see it.');
            } catch {
                this.toast('Saving failed. Check your internet connection.', 'error');
            } finally {
                this.saving = false;
            }
        },

        // ----- preview: click a section there to edit it -----
        frameDoc() {
            try {
                return document.getElementById('site-preview')?.contentDocument ?? null;
            } catch {
                return null;
            }
        },
        hookFrame() {
            const doc = this.frameDoc();
            if (!doc) return;
            doc.querySelectorAll('[data-section]').forEach((el) => {
                el.style.cursor = 'pointer';
                el.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.selected = el.dataset.section;
                    this.tab = 'page';
                    this.outlineSelected();
                    this.$nextTick(() => document.getElementById('section-' + this.selected)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
                });
            });
            this.outlineSelected();
        },
        outlineSelected() {
            const doc = this.frameDoc();
            if (!doc) return;
            doc.querySelectorAll('[data-section]').forEach((el) => {
                const on = el.dataset.section === this.selected;
                el.style.outline = on ? '3px solid #4f46e5' : '';
                el.style.outlineOffset = on ? '-3px' : '';
            });
        },
        scrollPreviewTo(id) {
            this.frameDoc()?.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
    };
}
