(() => {
    const $ = window.jQuery;
    if (typeof $?.fn.select2 !== 'function') {
        return;
    }

    for (const select of document.querySelectorAll('select[data-gic-select2]:not(.select2-hidden-accessible)')) {
        const modal = select.closest('.modal');
        const options = { width: '100%' };
        if (modal) {
            options.dropdownParent = $(modal);
        }

        $(select).select2(options);

        const selection = select.nextElementSibling.querySelector('.select2-selection');
        const describedBy = select.getAttribute('aria-describedby');
        if (describedBy) {
            selection.setAttribute('aria-describedby', describedBy);
        }
        if (select.classList.contains('is-invalid') || select.getAttribute('aria-invalid') === 'true') {
            selection.setAttribute('aria-invalid', 'true');
        }
    }
})();
