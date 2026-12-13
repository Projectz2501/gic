for (const trigger of document.querySelectorAll('[data-show-dialog]')) {
    const dialog = document.getElementById(trigger.dataset.showDialog);
    trigger.addEventListener('click', () => dialog.showModal());
}

for (const button of document.querySelectorAll('[data-close-dialog]')) {
    button.addEventListener('click', () => button.closest('dialog').close());
}

document.querySelector('[data-reopen-dialog]')?.showModal();
