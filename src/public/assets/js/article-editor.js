const editor = document.querySelector('[data-composition]');
const selectedList = editor.querySelector('[data-selected]');
const composition = editor.querySelector('[data-composition-value]');
const emptyComposition = editor.querySelector('[data-empty-composition]');
const itemTemplate = editor.querySelector('[data-item-template]');
const resultTemplate = editor.querySelector('[data-result-template]');
const browse = editor.querySelector('[data-browse]');
const quickText = editor.querySelector('[data-quick-text]');
const search = browse.querySelector('[data-search]');
const results = browse.querySelector('[data-results]');
const status = browse.querySelector('[data-browse-status]');
const more = browse.querySelector('[data-more]');
const textName = quickText.querySelector('[data-text-name]');
const text = quickText.querySelector('[data-text]');
const editorFeedback = editor.querySelector('[data-editor-feedback]');
const items = JSON.parse(editor.dataset.items);

let request;
let searchTimer;
let page = 1;

function element(tag, classes, textValue = '') {
    const node = document.createElement(tag);
    node.className = classes;
    node.textContent = textValue;
    return node;
}

function renderPreview(container, item, compact = false) {
    const heading = element('p', 'fw-semibold mb-1', item.name);
    container.append(heading);
    if (item.creator) {
        container.append(element('p', 'small text-body-secondary mb-2', item.creator));
    }

    if (typeof item.text === 'string' && !compact) {
        container.append(element('div', 'article-text article-preview-text', item.text));
        return;
    }
    if (compact && (item.mediaUrl || typeof item.text === 'string')) {
        const details = element('details', 'article-picker-preview');
        details.append(element('summary', 'article-picker-preview-label', editor.dataset.previewLabel));
        if (typeof item.text === 'string') {
            details.append(element('div', 'article-text article-preview-text', item.text));
        } else {
            renderMedia(details, item);
        }
        container.append(details);
        return;
    }

    if (!item.mediaUrl) {
        container.append(element('p', 'small text-body-secondary mb-0', editor.dataset.unavailable));
        return;
    }

    renderMedia(container, item);
}

function renderMedia(container, item) {
    if (item.type === 'IMAGE') {
        const image = element('img', 'img-fluid rounded article-editor-media');
        image.src = item.mediaUrl;
        image.alt = item.name;
        image.loading = 'lazy';
        container.append(image);
        return;
    }

    const player = element(item.type === 'AUDIO' ? 'audio' : 'video', 'w-100 article-editor-media');
    player.src = item.mediaUrl;
    player.controls = true;
    player.preload = 'none';
    player.setAttribute('aria-label', item.name);
    if (item.type === 'VIDEO') {
        player.playsInline = true;
    }
    container.append(player);
}

function renderItems() {
    selectedList.replaceChildren();
    emptyComposition.hidden = items.length > 0;
    items.forEach((item, index) => {
        const li = itemTemplate.content.firstElementChild.cloneNode(true);
        li.querySelector('[data-position]').textContent = String(index + 1);
        const up = li.querySelector('[data-move="-1"]');
        const down = li.querySelector('[data-move="1"]');
        renderPreview(li.querySelector('[data-preview]'), item);
        up.disabled = index === 0;
        down.disabled = index === items.length - 1;
        up.addEventListener('click', () => move(index, -1));
        down.addEventListener('click', () => move(index, 1));
        li.querySelector('[data-remove]').addEventListener('click', () => {
            items.splice(index, 1);
            renderItems();
            const next = selectedList.children[Math.min(index, items.length - 1)];
            (next?.querySelector('[data-remove]') ?? editor.querySelector('[data-open-browse]')).focus();
        });
        selectedList.append(li);
    });

    composition.value = JSON.stringify(items.map(item => item.kind === 'text'
        ? {kind: 'text', name: item.name, text: item.text}
        : {kind: 'content', contentId: item.contentId, versionId: item.versionId}));
}

function move(index, direction) {
    const position = index + direction;
    const [item] = items.splice(index, 1);
    items.splice(position, 0, item);
    renderItems();
    const row = selectedList.children[position];
    const sameDirection = row.querySelector(direction === -1 ? '[data-move="-1"]' : '[data-move="1"]');
    const next = sameDirection.disabled ? row.querySelector('[data-move]:not([disabled])') : sameDirection;
    next?.focus();
    editorFeedback.textContent = [item.name, position + 1, items.length].join(', ');
}

async function loadResults(nextPage) {
    request?.abort();
    request = new AbortController();
    const active = request;
    if (nextPage === 1) {
        results.replaceChildren();
    }
    status.hidden = true;
    more.hidden = true;
    browse.setAttribute('aria-busy', 'true');
    const url = new URL(editor.dataset.browseUrl);
    url.searchParams.set('q', search.value);
    url.searchParams.set('page', nextPage);
    const excluded = items.filter(item => item.kind === 'content').map(item => item.contentId);
    url.searchParams.set('exclude', excluded.join(','));

    try {
        const response = await fetch(url, {signal: active.signal, headers: {Accept: 'application/json'}});
        if (!response.ok) {
            throw new Error('Article content lookup failed');
        }
        const data = await response.json();
        if (active.signal.aborted) {
            return;
        }

        page = nextPage;
        for (const item of data.items) {
            if (items.some(current => current.contentId === item.contentId)) {
                continue;
            }

            const option = resultTemplate.content.firstElementChild.cloneNode(true);
            renderPreview(option.querySelector('[data-preview]'), item, true);
            option.querySelector('[data-pick]').addEventListener('click', () => {
                if (!items.some(current => current.contentId === item.contentId)) {
                    items.push(item);
                    renderItems();
                }
                browse.close();
            });
            results.append(option);
        }
        if (results.childElementCount === 0) {
            status.textContent = editor.dataset.empty;
            status.hidden = false;
        }
        more.hidden = !data.more;
    } catch (error) {
        if (!active.signal.aborted) {
            status.textContent = editor.dataset.failed;
            status.hidden = false;
        }
    } finally {
        if (request === active) {
            browse.removeAttribute('aria-busy');
        }
    }
}

editor.querySelector('[data-open-browse]').addEventListener('click', () => {
    browse.showModal();
    search.focus();
    loadResults(1);
});

search.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadResults(1), 200);
});

more.addEventListener('click', () => loadResults(page + 1));
browse.addEventListener('close', () => {
    clearTimeout(searchTimer);
    request?.abort();
});

editor.querySelector('[data-open-text]').addEventListener('click', () => {
    quickText.showModal();
    textName.focus();
});
quickText.querySelector('[data-add-text]').addEventListener('click', () => {
    const name = textName.value.trim();
    const value = text.value;
    if (name === '' || value.trim() === '') {
        (name === '' ? textName : text).focus();
        return;
    }

    items.push({kind: 'text', name, text: value});
    renderItems();
    textName.value = '';
    text.value = '';
    quickText.close();
});

for (const dialog of [browse, quickText]) {
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target instanceof HTMLInputElement) {
            event.preventDefault();
            if (dialog === quickText) {
                text.focus();
            }
        }
    });
}

renderItems();
