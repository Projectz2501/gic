const roleTabList = document.querySelector('[data-role-tabs]');
const tabs = Array.from(roleTabList.querySelectorAll('[role="tab"]'));

function selectTab(selected) {
    for (const tab of tabs) {
        const active = tab === selected;
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
        document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
    }
}

for (const tab of tabs) {
    tab.addEventListener('click', () => selectTab(tab));
    tab.addEventListener('keydown', (event) => {
        const index = tabs.indexOf(tab);
        let next;
        switch (event.key) {
            case 'ArrowLeft':
                next = (index + tabs.length - 1) % tabs.length;
                break;
            case 'ArrowRight':
                next = (index + 1) % tabs.length;
                break;
            case 'Home':
                next = 0;
                break;
            case 'End':
                next = tabs.length - 1;
                break;
            default:
                return;
        }
        event.preventDefault();
        selectTab(tabs[next]);
        tabs[next].focus();
    });
}

roleTabList.closest('form').addEventListener('invalid', (event) => {
    const pane = event.target.closest('[role="tabpanel"]');
    const tab = tabs.find((candidate) => candidate.getAttribute('aria-controls') === pane?.id);
    if (tab) {
        selectTab(tab);
    }
}, true);

selectTab(document.getElementById(roleTabList.dataset.firstTab));
