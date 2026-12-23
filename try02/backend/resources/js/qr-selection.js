const form = document.querySelector('#qr-selection');
const list = document.querySelector('#qr-brands');
const key = 'sake.qr.selected';
const selected = new Set();

function updateSelection() {
    form.elements.ids.value = [...selected].join(',');
    form.querySelector('output').textContent = selected.size + '件選択中';
    form.querySelectorAll('button').forEach(button => button.disabled = !selected.size);
    sessionStorage.setItem(key, form.elements.ids.value);
}

function restoreSelection() {
    selected.clear();
    const ids = sessionStorage.getItem(key);
    if (ids) ids.split(',').forEach(id => selected.add(id));
    list.querySelectorAll('input').forEach(box => box.checked = selected.has(box.value));
    updateSelection();
}

list.addEventListener('change', ({ target }) => {
    if (target.checked) selected.add(target.value);
    else selected.delete(target.value);
    updateSelection();
});

document.querySelector('#qr-clear').addEventListener('click', () => {
    sessionStorage.removeItem(key);
    restoreSelection();
});

window.addEventListener('pageshow', restoreSelection);
restoreSelection();
