const menu = document.querySelector('#sake-menu');
const template = document.querySelector('#menu-row');
const fields = row => [...row.querySelectorAll('input:not([name=stock_delta])')];
const deltaField = row => row.querySelector('[name=stock_delta]');
const emptyRow = row => fields(row).every(field => !field.value.trim());
let serial = 0;

const autoFields = row => row.querySelectorAll('[name=name], [name=area_name], [name=flavor], [name=comment], [name=food_pairing]');

const singleLine = value => String(value ?? '').replace(/[\r\n]+/g, ' ');

function fill(row, product) {
    for (const field of autoFields(row)) {
        field.value = singleLine(product[field.name]);
    }
    row.dataset.product = product.name;
}

function setupSearch(row, status, input) {
    const byPrice = input.name === 'glass_price';
    const list = input.nextElementSibling;
    list.id = 'options-' + ++serial;
    input.setAttribute('aria-controls', list.id);
    let timer, request, index, candidates;

    function close() {
        clearTimeout(timer);
        request?.abort();
        list.hidden = true;
        list.replaceChildren();
        index = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    function choose(item) {
        close();
        if (row.dataset.product !== item.name) fill(row, item);
        // 変換確定・候補タップ・Enterのいずれも、検索元で価格補完を判定する。
        if (!byPrice) {
            for (const key of ['glass_price', 'go_price']) {
                row.querySelector('[name=' + key + ']').value = item[key] ?? '';
            }
        }
        status.textContent = '';
        row.dispatchEvent(new Event('menu-changed', { bubbles: true }));
    }

    async function search(value, enter = false) {
        const controller = new AbortController();
        request = controller;
        try {
            const url = new URL(menu.dataset.search, location.href);
            url.searchParams.set(byPrice ? 'glass_price' : 'q', value);
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(response.status);
            const { items, exact } = await response.json();
            if (controller.signal.aborted || !row.isConnected || input.value.trim() !== value) return;
            if (!byPrice && (exact || (enter && items.length))) {
                choose(items[0]);
                return;
            }
            if (document.activeElement !== input) return;
            if (!items.length) {
                status.textContent = '該当する銘柄がありません。手入力できます。';
                return;
            }
            candidates = items;
            items.forEach((item, i) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.id = list.id + '-' + i;
                option.tabIndex = -1;
                option.setAttribute('role', 'option');
                option.textContent = item.number + '　' + item.name;
                if (byPrice) {
                    const difference = item.glass_price - Number(value);
                    const gap = difference === 0 ? '同額' : (difference > 0 ? '+' : '') + difference.toLocaleString('ja-JP') + '円';
                    const price = document.createElement('strong');
                    price.textContent = item.glass_price.toLocaleString('ja-JP') + '円（' + gap + '）';
                    option.prepend(price);
                }
                option.onmousedown = event => event.preventDefault();
                option.onclick = () => choose(item);
                list.append(option);
            });
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        } catch (error) {
            if (!controller.signal.aborted) {
                status.textContent = error.message === '401' ? '再ログインしてください。' : '候補を取得できませんでした。';
            }
        }
    }

    function changed(event) {
        close();
        status.textContent = '';
        // 銘柄を変更しても手入力のNo・グラス価格・1合価格は維持する。
        if (!byPrice && row.dataset.product && row.dataset.product !== input.value) {
            delete row.dataset.product;
            for (const field of autoFields(row)) if (field !== input) field.value = '';
        }
        if (event.isComposing) return;
        if (byPrice) input.value = input.value.normalize('NFKC').replaceAll(',', '').trim();
        const value = input.value.trim();
        if (value && input.validity.valid) timer = setTimeout(() => search(value), 200);
    }
    input.addEventListener('input', changed);
    input.addEventListener('compositionend', changed);
    input.addEventListener('keydown', event => {
        if (event.isComposing || event.keyCode === 229) return;
        if (event.key === 'Escape') return close();
        if (event.key === 'Enter') {
            event.preventDefault();
            if (!list.hidden) return choose(candidates[Math.max(index, 0)]);
            // 入力直後の検索待ちと、完全一致で候補が閉じた後の確定にも対応する。
            const value = input.value.trim();
            if (!byPrice && value) {
                close();
                search(value, true);
            }
            return;
        }
        if (list.hidden) return;
        const options = [...list.children];
        if (!['ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        index = event.key === 'ArrowDown' ? (index + 1) % options.length
            : index <= 0 ? options.length - 1 : index - 1;
        options.forEach((option, i) => option.setAttribute('aria-selected', String(i === index)));
        input.setAttribute('aria-activedescendant', options[index].id);
        options[index].scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
    // 名前を入力してすぐTab移動しても、完全一致の結果は受け取る。
    // 他の欄に入力し始めた場合は遅れて届く結果で上書きしない。
    row.addEventListener('input', event => {
        if (event.target !== input) close();
    });
    row.addEventListener('focusout', event => {
        if (!list.hidden && !list.contains(event.relatedTarget)) close();
    });
}

const sections = [...menu.querySelectorAll('section[data-store]')];
const selector = menu.querySelector('#menu-store');
if (selector) {
    const switchStore = () => {
        for (const section of sections) section.hidden = section.dataset.store !== selector.value;
        try {
            localStorage.setItem('sake-menu-store', selector.value);
        } catch { /* 端末保存が無効でも店舗の切り替えは可能 */ }
    };
    try {
        const last = localStorage.getItem('sake-menu-store');
        if (sections.some(section => section.dataset.store === last)) selector.value = last;
    } catch { /* 先頭の店舗を表示 */ }
    selector.addEventListener('change', switchStore);
    switchStore();
}

const dirty = new Set();
window.addEventListener('beforeunload', event => {
    if (dirty.size) {
        event.preventDefault();
        event.returnValue = true;
    }
});

for (const section of sections) {
    const body = section.querySelector('tbody');
    const status = section.querySelector('[role=status]');
    const pdf = section.querySelector('[data-pdf]');
    const save = section.querySelector('[data-save]');
    const state = section.querySelector('[data-state]');
    const note = section.querySelector('.menu-footnote input');
    const saved = savedMenus[section.dataset.store];
    let revision = saved?.revision ?? 0;

    function changed() {
        dirty.add(section);
        state.textContent = '未保存の変更あり';
        status.textContent = '';
    }

    function readRows() {
        return [...body.rows].map(row =>
            Object.fromEntries(fields(row).map(field => [field.name, field.value.trim()]))
        );
    }

    section.addEventListener('input', event => {
        if (event.target.name !== 'stock_delta') changed();
        else status.textContent = '';
    });
    section.addEventListener('menu-changed', changed);
    async function saveMenu(rows, adjustments = []) {
        const payload = { revision, items: rows, note: note.value };
        if (adjustments.length) {
            payload.adjustment = { items: adjustments };
        }
        status.textContent = '保存中…';
        const response = await fetch(save.dataset.save, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': menu.querySelector('[name=_token]').value,
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify(payload),
        });
        if ([401, 419].includes(response.status)) {
            throw new Error('保存できませんでした。再ログインしてください。');
        }
        const data = await response.json();
        if (!response.ok) throw new Error(data.errors?.stock?.[0] || data.message || '保存できませんでした。');
        revision = data.revision;
        dirty.delete(section);
        state.textContent = '保存済み';
        if (adjustments.length) {
            for (const row of body.rows) deltaField(row).value = '0';
        }
    }

    save.onclick = async () => {
        for (const field of section.querySelectorAll('input')) if (!field.reportValidity()) return;
        section.inert = true;
        try {
            await saveMenu(readRows());
            status.textContent = pdf.dataset.pdf + 'のメニューを保存しました。';
        } catch (error) {
            status.textContent = error instanceof TypeError || error instanceof SyntaxError
                ? '保存結果を確認できません。通信状況を確認してください。' : error.message;
        } finally {
            section.inert = false;
        }
    };

    function add() {
        const row = template.content.firstElementChild.cloneNode(true);
        for (const input of row.querySelectorAll('[role=combobox]')) setupSearch(row, status, input);
        body.append(row);
        return row;
    }

    function refresh() {
        for (const row of body.rows) {
            row.querySelector('[data-move=up]').disabled = !row.previousElementSibling;
            row.querySelector('[data-move=down]').disabled = !row.nextElementSibling;
        }
    }

    if (saved) {
        // 現在のマスターを再検索せず、手入力のNo・価格・行順をそのまま復元する。
        for (const item of saved.items) {
            const row = add();
            for (const field of fields(row)) field.value = singleLine(item[field.name]);
            row.dataset.product = item.name ?? '';
        }
        note.value = saved.note ?? '';
    }
    if (!body.rows.length) add();
    state.textContent = saved ? '保存済み' : '新規メニュー';
    refresh();
    section.querySelector('[data-add]').onclick = () => {
        const row = add();
        deltaField(row).value = '-1';
        changed();
        refresh();
        body.closest('.menu-table').scrollLeft = 0;
        row.querySelector('[name=name]').focus();
    };
    pdf.onclick = async () => {
        if (pdf.disabled) return;
        for (const field of section.querySelectorAll('input')) if (!field.reportValidity()) return;
        const rows = [];
        const items = [];
        for (const [index, row] of readRows().entries()) {
            if (!Object.values(row).some(Boolean)) continue;
            const delta = Number(deltaField(body.rows[index]).value);
            if (delta && !row.name) {
                status.textContent = (index + 1) + '行目の日本酒名を入力してください。';
                return;
            }
            if (delta) items.push({ name: row.name, delta });
            rows.push(row);
        }
        if (!rows.length) {
            status.textContent = '出力する行を入力してください。';
            return;
        }
        if (!confirm(items.length ? 'メニューを保存し、ストックを変更してPDFを出力しますか？' : '在庫を変更せずにメニューを保存し、PDFを出力しますか？')) return;
        pdf.disabled = true;
        section.inert = true;
        status.textContent = 'PDFを作成しています…';
        let phase = 'pdf';
        try {
            const count = await downloadMenuPdf(rows, pdf.dataset.pdf, note.value.trim(), async () => {
                phase = 'save';
                await saveMenu(rows, items);
                phase = 'download';
            });
            status.textContent = 'メニューを保存しました。' + (items.length ? 'ストックを更新しました。' : '') + rows.length + '件をA4横・' + count + 'ページで出力しました。';
        } catch (error) {
            if (phase === 'save') {
                status.textContent = error instanceof TypeError || error instanceof SyntaxError
                    ? '更新結果を確認できません。同じ入力のまま再試行してください。' : error.message;
            } else {
                status.textContent = phase === 'download'
                    ? 'メニューは保存済みです。ストック増減を0にして再度出力してください。' : 'PDFを作成できませんでした。';
            }
        } finally {
            section.inert = false;
            pdf.disabled = false;
        }
    };
    body.addEventListener('click', event => {
        const row = event.target.closest('tr');
        if (!row) return;
        if (event.target.matches('[data-delete]')) {
            if (!emptyRow(row) && !confirm('この行をメニューから削除しますか？')) return;
            row.remove();
            changed();
            refresh();
            return;
        }
        const move = event.target.dataset.move;
        if (!move) return;
        if (move === 'up') row.previousElementSibling?.before(row);
        else row.nextElementSibling?.after(row);
        refresh();
        changed();
        row.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
}
