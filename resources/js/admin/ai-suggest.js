// The story editor's AI proposals (SEO tab): asked for on a click, never applied by themselves. Picking one fills
// the field and keeps the proposal's token, so saving records the field as AI-assisted and reviewed (AI Act Art. 50).
const FIELD_IDS = { seo_title: 'f-seo_title', seo_description: 'f-seo_description', standfirst: 'f-standfirst' };

export const aiSuggest = (config) => ({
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
            this.token = data.token;
            this.demo = data.demo === true;
        } catch {
            this.error = config.failed;
        } finally {
            this.busy = false;
        }
    },
    use(field, text) {
        const input = document.getElementById(FIELD_IDS[field]);

        if (input === null) {
            return;
        }

        input.value = text;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        this.chosen[field] = text;
        this.tokens[field] = this.token;
    },
});
