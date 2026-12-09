// Copy a one-time secret: <button data-nf-copy="#key" data-nf-copied="Copied">Copy</button>.
// The button says it worked (its label changes for two seconds, announced by a live region).
export function initCopy() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-nf-copy]');

        if (!button) {
            return;
        }

        const target = document.querySelector(button.dataset.nfCopy);

        if (!target) {
            return;
        }

        try {
            await navigator.clipboard.writeText('value' in target ? target.value : target.textContent.trim());
        } catch {
            target.select?.();

            return;
        }

        const label = button.querySelector('[data-nf-copy-label]') ?? button;
        const original = label.textContent;
        label.textContent = button.dataset.nfCopied ?? original;
        window.setTimeout(() => {
            label.textContent = original;
        }, 2000);
    });
}
