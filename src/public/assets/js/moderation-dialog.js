for (const trigger of document.querySelectorAll('[data-show-dialog]')) {
    const dialog = document.getElementById(trigger.dataset.showDialog);
    trigger.addEventListener('click', () => dialog.showModal());
}

for (const button of document.querySelectorAll('[data-close-dialog]')) {
    button.addEventListener('click', () => button.closest('dialog').close());
}

document.querySelector('[data-reopen-dialog]')?.showModal();

const imageDialog = document.getElementById('article-image-dialog');
if (imageDialog?.showModal) {
    const image = imageDialog.querySelector('img');
    let trigger;

    for (const link of document.querySelectorAll('[data-preview-image]')) {
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            event.preventDefault();
            trigger = link;
            image.alt = link.querySelector('img').alt;
            image.src = link.href;
            imageDialog.showModal();
        });
    }

    imageDialog.addEventListener('close', () => trigger?.focus({ preventScroll: true }));
}
