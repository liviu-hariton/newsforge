// Destructive actions confirm in one shared dialog (layouts/admin.blade.php).
// A form with data-confirm="question" and data-confirm-button="Șterge produsul"
// submits only after the person confirms; without JavaScript it submits as is.
import Modal from '@tabler/core/js/src/bootstrap/modal';

export const initConfirm = () => {
    const element = document.getElementById('nf-confirm');
    if (element === null) {
        return;
    }

    const modal = Modal.getOrCreateInstance(element);
    const message = element.querySelector('[data-nf-confirm-message]');
    const button = element.querySelector('[data-nf-confirm-button]');
    let pending = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        pending = form;
        message.textContent = form.dataset.confirm;
        button.textContent = form.dataset.confirmButton ?? button.dataset.default;
        modal.show();
    });

    button.addEventListener('click', () => {
        if (pending === null) {
            return;
        }

        pending.dataset.confirmed = 'true';
        modal.hide();
        pending.requestSubmit();
    });

    element.addEventListener('hidden.bs.modal', () => {
        pending = null;
    });
};
