// The story editor (Content): TipTap on the article canvas, with Newsforge's
// own blocks (image, gallery, embed, pull quote, fact box), a "/" block menu,
// a shared media picker and comma-below ș ț on paste. The body is kept as
// TipTap JSON in a hidden input; the server normalises and renders it.
// Loaded only on editor screens (its own Vite entry).
import { Editor, Node, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Placeholder, CharacterCount } from '@tiptap/extensions';
import { TableKit } from '@tiptap/extension-table';
import { initPresence } from './presence';

const CEDILLA = { 'ş': 'ș', 'Ş': 'Ș', 'ţ': 'ț', 'Ţ': 'Ț' };
const commas = (text) => text.replace(/[şŞţŢ]/g, (c) => CEDILLA[c]);

const t = (key) => (window.nfEditorStrings ?? {})[key] ?? key;

// ---- Media picker (one per page, shared by the editor and image fields) ----

const pickerStore = () => ({
    open: false,
    multiple: false,
    query: '',
    items: [],
    selected: [],
    loading: false,
    url: '',
    resolve: null,

    choose(options = {}) {
        this.multiple = options.multiple ?? false;
        this.selected = [];
        this.query = '';
        this.open = true;
        this.search();

        return new Promise((resolve) => {
            this.resolve = resolve;
        });
    },

    async search() {
        this.loading = true;
        const response = await fetch(`${this.url}?q=${encodeURIComponent(this.query)}`, { headers: { Accept: 'application/json' } });
        this.items = response.ok ? await response.json() : [];
        this.loading = false;
    },

    toggle(item) {
        if (!this.multiple) {
            this.finish([item]);

            return;
        }

        const index = this.selected.findIndex((selected) => selected.id === item.id);
        index === -1 ? this.selected.push(item) : this.selected.splice(index, 1);
    },

    isSelected(item) {
        return this.selected.some((selected) => selected.id === item.id);
    },

    finish(items = this.selected) {
        this.open = false;
        this.resolve?.(items);
        this.resolve = null;
    },

    cancel() {
        this.finish([]);
    },
});

// ---- Block node views (plain DOM: ProseMirror owns these nodes) ----

const thumbUrl = (base, id) => base.replace('__ID__', id);

const field = (tag, attrs, onInput) => {
    const element = document.createElement(tag);
    Object.assign(element, attrs);
    element.addEventListener('input', () => onInput(element.value));
    element.addEventListener('keydown', (event) => event.stopPropagation());

    return element;
};

const blockFrame = (label) => {
    const dom = document.createElement('div');
    dom.className = 'nf-block';
    dom.setAttribute('contenteditable', 'false');
    const caption = document.createElement('div');
    caption.className = 'nf-block__label';
    caption.textContent = label;
    dom.append(caption);

    return dom;
};

const updateAttrs = (editor, getPos, attrs) => {
    const pos = typeof getPos === 'function' ? getPos() : null;
    if (pos === null || pos === undefined) {
        return;
    }

    editor.view.dispatch(editor.view.state.tr.setNodeMarkup(pos, undefined, { ...editor.view.state.doc.nodeAt(pos).attrs, ...attrs }));
};

const atomNode = (name, attributes, view) =>
    Node.create({
        name,
        group: 'block',
        atom: true,
        draggable: true,
        selectable: true,
        addAttributes: () => attributes,
        parseHTML: () => [{ tag: `div[data-type="${name}"]` }],
        renderHTML: ({ HTMLAttributes }) => ['div', mergeAttributes(HTMLAttributes, { 'data-type': name })],
        addNodeView: () => view,
    });

const imageNode = (options) =>
    atomNode('nfImage', { mediaId: { default: null }, caption: { default: null }, ratio: { default: 'original' } }, ({ node, editor, getPos }) => {
        const dom = blockFrame(t('image'));
        const img = document.createElement('img');
        img.className = 'nf-block__image';
        img.alt = '';
        img.src = node.attrs.mediaId ? thumbUrl(options.previewUrl, node.attrs.mediaId) : '';
        const caption = field('input', { type: 'text', className: 'form-control form-control-sm', placeholder: t('caption_placeholder'), value: node.attrs.caption ?? '' }, (value) => updateAttrs(editor, getPos, { caption: value || null }));
        const ratio = field('select', { className: 'form-select form-select-sm', value: node.attrs.ratio }, (value) => updateAttrs(editor, getPos, { ratio: value }));
        for (const [value, label] of Object.entries(t('ratios'))) {
            ratio.add(new Option(label, value, false, value === node.attrs.ratio));
        }
        const row = document.createElement('div');
        row.className = 'nf-block__row';
        row.append(caption, ratio);
        dom.append(img, row);

        return { dom, update: (updated) => updated.type.name === 'nfImage', stopEvent: (event) => event.target instanceof HTMLInputElement || event.target instanceof HTMLSelectElement };
    });

const galleryNode = (options) =>
    atomNode('nfGallery', { mediaIds: { default: [] } }, ({ node, editor, getPos }) => {
        const dom = blockFrame(t('gallery'));
        const grid = document.createElement('div');
        grid.className = 'nf-block__grid';
        const render = (ids) => {
            grid.replaceChildren(...ids.map((id) => Object.assign(document.createElement('img'), { src: thumbUrl(options.previewUrl, id), alt: '' })));
        };
        render(node.attrs.mediaIds ?? []);
        const add = Object.assign(document.createElement('button'), { type: 'button', className: 'btn btn-sm', textContent: t('add_images') });
        add.addEventListener('click', async () => {
            const items = await window.Alpine.store('nfPicker').choose({ multiple: true });
            if (items.length > 0) {
                const ids = [...(node.attrs.mediaIds ?? []), ...items.map((item) => item.id)];
                updateAttrs(editor, getPos, { mediaIds: ids });
                render(ids);
            }
        });
        dom.append(grid, add);

        return { dom, update: (updated) => updated.type.name === 'nfGallery', stopEvent: (event) => event.target instanceof HTMLButtonElement };
    });

const embedNode = () =>
    atomNode('nfEmbed', { url: { default: '' }, title: { default: null } }, ({ node, editor, getPos }) => {
        const dom = blockFrame(t('embed'));
        const url = field('input', { type: 'url', className: 'form-control form-control-sm font-monospace', placeholder: 'https://', value: node.attrs.url ?? '' }, (value) => updateAttrs(editor, getPos, { url: value }));
        const title = field('input', { type: 'text', className: 'form-control form-control-sm mt-2', placeholder: t('embed_title'), value: node.attrs.title ?? '' }, (value) => updateAttrs(editor, getPos, { title: value || null }));
        const help = Object.assign(document.createElement('p'), { className: 'nf-block__help', textContent: t('embed_help') });
        dom.append(url, title, help);

        return { dom, update: (updated) => updated.type.name === 'nfEmbed', stopEvent: (event) => event.target instanceof HTMLInputElement };
    });

const pullquoteNode = () =>
    atomNode('nfPullquote', { text: { default: '' }, cite: { default: null } }, ({ node, editor, getPos }) => {
        const dom = blockFrame(t('pullquote'));
        const text = field('textarea', { className: 'form-control nf-block__quote', rows: 2, placeholder: t('quote_placeholder'), value: node.attrs.text ?? '' }, (value) => updateAttrs(editor, getPos, { text: commas(value) }));
        const cite = field('input', { type: 'text', className: 'form-control form-control-sm mt-2', placeholder: t('cite_placeholder'), value: node.attrs.cite ?? '' }, (value) => updateAttrs(editor, getPos, { cite: value || null }));
        dom.append(text, cite);

        return { dom, update: (updated) => updated.type.name === 'nfPullquote', stopEvent: (event) => event.target instanceof HTMLTextAreaElement || event.target instanceof HTMLInputElement };
    });

// A poll from Engagement → Polls, chosen by its question.
const pollNode = (options) =>
    atomNode('nfPoll', { pollId: { default: null } }, ({ node, editor, getPos }) => {
        const dom = blockFrame(t('poll'));
        const select = document.createElement('select');
        select.className = 'form-select form-select-sm';
        select.setAttribute('aria-label', t('poll'));
        select.append(Object.assign(document.createElement('option'), { value: '', textContent: t('poll_choose') }));
        select.addEventListener('change', () => updateAttrs(editor, getPos, { pollId: select.value ? Number(select.value) : null }));
        const help = Object.assign(document.createElement('p'), { className: 'nf-block__help', textContent: t('poll_help') });
        dom.append(select, help);
        if (options.pollsUrl) {
            fetch(options.pollsUrl, { headers: { Accept: 'application/json' } })
                .then((response) => (response.ok ? response.json() : []))
                .then((polls) => {
                    polls.forEach((poll) => select.append(Object.assign(document.createElement('option'), { value: String(poll.id), textContent: poll.open ? poll.question : `${poll.question} (${t('poll_closed')})`, selected: poll.id === node.attrs.pollId })));
                })
                .catch(() => {});
        }

        return { dom, update: (updated) => updated.type.name === 'nfPoll', stopEvent: (event) => event.target instanceof HTMLSelectElement };
    });

// A fact box holds ordinary editable blocks under a title.
const Factbox = Node.create({
    name: 'nfFactbox',
    group: 'block',
    content: 'block+',
    defining: true,
    addAttributes: () => ({ title: { default: null } }),
    parseHTML: () => [{ tag: 'aside[data-type="nfFactbox"]' }],
    renderHTML: ({ HTMLAttributes }) => ['aside', mergeAttributes(HTMLAttributes, { 'data-type': 'nfFactbox', class: 'nf-block nf-block--factbox' }), 0],
    addNodeView: () => ({ node, editor, getPos }) => {
        const dom = document.createElement('aside');
        dom.className = 'nf-block nf-block--factbox';
        const title = field('input', { type: 'text', className: 'form-control form-control-sm nf-block__factbox-title', placeholder: t('factbox_title'), value: node.attrs.title ?? '' }, (value) => updateAttrs(editor, getPos, { title: value || null }));
        title.setAttribute('contenteditable', 'false');
        const contentDOM = document.createElement('div');
        dom.append(title, contentDOM);

        return { dom, contentDOM, update: (updated) => updated.type.name === 'nfFactbox', stopEvent: (event) => event.target === title, ignoreMutation: (mutation) => mutation.target === title };
    },
});

// ---- The "/" block menu ----

const blockItems = (editor, config = {}) => [
    { key: 'paragraph', icon: 'T', run: () => editor.chain().focus().setParagraph().run() },
    { key: 'heading2', icon: 'H2', run: () => editor.chain().focus().toggleHeading({ level: 2 }).run() },
    { key: 'heading3', icon: 'H3', run: () => editor.chain().focus().toggleHeading({ level: 3 }).run() },
    { key: 'bulletList', icon: '•', run: () => editor.chain().focus().toggleBulletList().run() },
    { key: 'orderedList', icon: '1.', run: () => editor.chain().focus().toggleOrderedList().run() },
    { key: 'blockquote', icon: '“', run: () => editor.chain().focus().toggleBlockquote().run() },
    { key: 'image', icon: '▣', run: async () => {
        const [item] = await window.Alpine.store('nfPicker').choose();
        if (item) {
            editor.chain().focus().insertContent({ type: 'nfImage', attrs: { mediaId: item.id } }).run();
        }
    } },
    { key: 'gallery', icon: '▦', run: async () => {
        const items = await window.Alpine.store('nfPicker').choose({ multiple: true });
        if (items.length > 0) {
            editor.chain().focus().insertContent({ type: 'nfGallery', attrs: { mediaIds: items.map((item) => item.id) } }).run();
        }
    } },
    { key: 'embed', icon: '⧉', run: () => editor.chain().focus().insertContent({ type: 'nfEmbed', attrs: { url: '' } }).run() },
    { key: 'pullquote', icon: '❝', run: () => editor.chain().focus().insertContent({ type: 'nfPullquote', attrs: { text: '' } }).run() },
    ...(config.pollsUrl ? [{ key: 'poll', icon: '◔', run: () => editor.chain().focus().insertContent({ type: 'nfPoll', attrs: { pollId: null } }).run() }] : []),
    { key: 'factbox', icon: 'i', run: () => editor.chain().focus().insertContent({ type: 'nfFactbox', content: [{ type: 'paragraph' }] }).run() },
    { key: 'table', icon: '▤', run: () => editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run() },
    { key: 'horizontalRule', icon: '—', run: () => editor.chain().focus().setHorizontalRule().run() },
];

// ---- The Alpine component ----

const articleEditor = (config) => {
    let editor = null;

    return {
        words: 0,
        dirty: false,
        active: {},
        slash: { open: false, top: 0, left: 0, index: 0, items: [] },
        link: { open: false, href: '' },

        init() {
            editor = new Editor({
                element: this.$refs.canvas,
                content: config.body ?? { type: 'doc', content: [{ type: 'paragraph' }] },
                extensions: [
                    StarterKit.configure({ heading: { levels: [2, 3, 4] }, code: false, codeBlock: false, underline: false, link: { openOnClick: false, autolink: true, protocols: ['mailto'], HTMLAttributes: { rel: 'noopener', target: null } } }),
                    Placeholder.configure({ placeholder: t('placeholder') }),
                    CharacterCount,
                    TableKit.configure({ table: { resizable: false } }),
                    imageNode(config),
                    galleryNode(config),
                    embedNode(),
                    pullquoteNode(),
                    pollNode(config),
                    Factbox,
                ],
                editorProps: {
                    attributes: { class: 'nf-canvas__body', 'aria-label': t('body'), 'aria-multiline': 'true', role: 'textbox' },
                    transformPastedText: commas,
                    transformPastedHTML: commas,
                    handleKeyDown: (view, event) => this.slashKey(event),
                },
                onUpdate: () => this.sync(true),
                onSelectionUpdate: () => this.refresh(),
            });
            this.$el.nfEditor = editor;
            this.sync(false);

            window.addEventListener('beforeunload', (event) => {
                if (this.dirty) {
                    event.preventDefault();
                }
            });
            this.$el.closest('form')?.addEventListener('submit', () => {
                this.sync(false);
                this.dirty = false;
            });
        },

        destroy() {
            editor?.destroy();
        },

        sync(changed) {
            this.$refs.input.value = JSON.stringify(editor.getJSON());
            this.words = editor.storage.characterCount.words();
            this.dirty = this.dirty || changed;
            this.refresh();
            this.watchSlash();
        },

        refresh() {
            this.active = {
                bold: editor.isActive('bold'),
                italic: editor.isActive('italic'),
                link: editor.isActive('link'),
                heading2: editor.isActive('heading', { level: 2 }),
                heading3: editor.isActive('heading', { level: 3 }),
                bulletList: editor.isActive('bulletList'),
                orderedList: editor.isActive('orderedList'),
                blockquote: editor.isActive('blockquote'),
            };
        },

        run(command) {
            const chain = editor.chain().focus();
            ({
                bold: () => chain.toggleBold().run(),
                italic: () => chain.toggleItalic().run(),
                heading2: () => chain.toggleHeading({ level: 2 }).run(),
                heading3: () => chain.toggleHeading({ level: 3 }).run(),
                bulletList: () => chain.toggleBulletList().run(),
                orderedList: () => chain.toggleOrderedList().run(),
                blockquote: () => chain.toggleBlockquote().run(),
                undo: () => chain.undo().run(),
                redo: () => chain.redo().run(),
                link: () => {
                    this.link.href = editor.getAttributes('link').href ?? '';
                    this.link.open = true;
                    this.$nextTick(() => this.$refs.linkInput?.focus());
                },
            })[command]?.();
        },

        applyLink() {
            const href = this.link.href.trim();
            const chain = editor.chain().focus().extendMarkRange('link');
            href === '' ? chain.unsetLink().run() : chain.setLink({ href }).run();
            this.link.open = false;
        },

        cancelLink() {
            this.link.open = false;
            editor.commands.focus();
        },

        insert(key) {
            blockItems(editor, config).find((item) => item.key === key)?.run();
        },

        // "/" at the start of an empty paragraph opens the block menu.
        watchSlash() {
            const { $from } = editor.state.selection;
            const text = $from.parent.textContent;
            if ($from.parent.type.name === 'paragraph' && text.startsWith('/') && !text.includes(' ')) {
                const coords = editor.view.coordsAtPos($from.pos);
                const box = this.$refs.canvas.getBoundingClientRect();
                const filter = text.slice(1).toLowerCase();
                this.slash.items = blockItems(editor, config).filter((item) => t('blocks')[item.key].toLowerCase().includes(filter));
                this.slash.top = coords.bottom - box.top + 6;
                this.slash.left = coords.left - box.left;
                this.slash.index = 0;
                this.slash.open = this.slash.items.length > 0;
            } else {
                this.slash.open = false;
            }
        },

        slashKey(event) {
            if (!this.slash.open) {
                return false;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                const step = event.key === 'ArrowDown' ? 1 : -1;
                this.slash.index = (this.slash.index + step + this.slash.items.length) % this.slash.items.length;

                return true;
            }
            if (event.key === 'Enter') {
                this.choose(this.slash.items[this.slash.index]);

                return true;
            }
            if (event.key === 'Escape') {
                this.slash.open = false;

                return true;
            }

            return false;
        },

        choose(item) {
            const { $from } = editor.state.selection;
            editor.chain().focus().deleteRange({ from: $from.start(), to: $from.end() }).run();
            this.slash.open = false;
            item?.run();
        },

        label(key) {
            return t('blocks')[key] ?? key;
        },
    };
};

// An image field outside the canvas (lead image, author photo).
const imageField = (config) => ({
    id: config.id ?? null,
    thumb: config.thumb ?? null,
    async pick() {
        const [item] = await window.Alpine.store('nfPicker').choose();
        if (item) {
            this.id = item.id;
            this.thumb = item.thumb;
        }
    },
    clear() {
        this.id = null;
        this.thumb = null;
    },
});

document.addEventListener('alpine:init', () => {
    initPresence(window.Alpine);
    window.Alpine.store('nfPicker', pickerStore());
    window.Alpine.data('nfArticleEditor', articleEditor);
    window.Alpine.data('nfImageField', imageField);
});
