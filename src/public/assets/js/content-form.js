(() => {
    const select = document.querySelector('[data-content-type]');
    if (!select) {
        return;
    }

    const form = select.form;
    const textGroup = form.querySelector('[data-content-text]');
    const mediaGroup = form.querySelector('[data-content-media]');
    const text = textGroup.querySelector('textarea');
    const media = mediaGroup.querySelector('input');

    function updatePayloadFields() {
        const option = select.selectedOptions[0];
        const control = window.jQuery?.(select);
        const result = control?.hasClass('select2-hidden-accessible') ? control.select2('data')[0] : null;
        const code = result?.code ?? option?.dataset.typeCode;
        const isText = code === 'TEXT';
        const isMedia = Boolean(code) && !isText;

        textGroup.hidden = text.disabled = !isText;
        const needsPayload = !form.dataset.originalTypeId || select.value !== form.dataset.originalTypeId;
        text.required = isText && needsPayload;
        mediaGroup.hidden = media.disabled = !isMedia;
        media.required = isMedia && needsPayload;
        media.accept = result?.accept ?? option?.dataset.typeAccept ?? '';
    }

    if (window.jQuery) {
        window.jQuery(select).on('change', updatePayloadFields);
    } else {
        select.addEventListener('change', updatePayloadFields);
    }
    updatePayloadFields();
})();
