(() => {
    const $ = window.jQuery;
    if (typeof $?.fn.select2 !== 'function') {
        return;
    }

    const messages = JSON.parse(document.body.dataset.gicSelect2Language);
    const language = {
        errorLoading: () => messages.errorLoading,
        inputTooLong: ({input, maximum}) => messages.inputTooLong.replace('{count}', input.length - maximum),
        inputTooShort: ({input, minimum}) => messages.inputTooShort.replace('{count}', minimum - input.length),
        loadingMore: () => messages.loadingMore,
        maximumSelected: ({maximum}) => messages.maximumSelected.replace('{count}', maximum),
        noResults: () => messages.noResults,
        searching: () => messages.searching,
        removeAllItems: () => messages.removeAllItems,
        removeItem: () => messages.removeItem,
        search: () => messages.search,
    };

    for (const select of document.querySelectorAll('select[data-gic-select2]:not(.select2-hidden-accessible)')) {
        const modal = select.closest('.modal');
        const options = {width: '100%', language};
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
