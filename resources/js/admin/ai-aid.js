// The story editor's AI tab: one aid per section, asked for on a click and never applied by itself. Picking a
// proposal fills the field and keeps the proposal's token, so saving records the field as AI-assisted and reviewed
// (AI Act Art. 50). Tags are added to the tags field; copy-edit findings are only listed.
export const aiAid = (config) => ({
    busy: false,
    error: '',
    demo: false,
    proposals: null,
    token: null,
    tokens: {},
    chosen: {},
    async ask() {
        this.busy = true;
        this.error = '';

        try {
            const response = await fetch(config.url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                this.error = data.message ?? config.failed;

                return;
            }

            this.proposals = data.proposals;
            this.token = data.token ?? null;
            this.demo = data.demo === true;
        } catch {
            this.error = config.failed;
        } finally {
            this.busy = false;
        }
    },
    fill(id, value) {
        const input = document.getElementById(id);

        if (input === null) {
            return false;
        }

        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));

        return true;
    },
    use(field, text) {
        if (this.fill(`f-${field}`, text)) {
            this.chosen[field] = text;
            this.tokens[field] = this.token;
        }
    },
    useAll(field, list) {
        if (this.fill(`f-${field}`, list.join('\n'))) {
            this.chosen[field] = true;
            this.tokens[field] = this.token;
        }
    },
    addTag(tag) {
        const input = document.getElementById('f-tags');

        if (input === null) {
            return;
        }

        const tags = input.value.split(',').map((item) => item.trim()).filter((item) => item !== '');

        if (!tags.some((item) => item.toLowerCase() === tag.toLowerCase())) {
            tags.push(tag);
            this.fill('f-tags', tags.join(', '));
        }

        this.chosen[tag] = true;
    },
});
