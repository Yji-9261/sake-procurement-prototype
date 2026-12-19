function csvCell(cell) {
    const value = cell.textContent;
    // 表計算ソフトが銘柄やコメントを数式として実行しないようにする。
    const safe = /^\s*[=+@-]/.test(value) ? "'" + value : value;
    return '"' + safe.replaceAll('"', '""') + '"';
}

function downloadCsv(table, store) {
    const rows = Array.from(table.rows, row =>
        Array.from(row.cells).slice(1).map(csvCell).join(',')
    );
    const file = new Blob(['\uFEFF', rows.join('\r\n'), '\r\n'], { type: 'text/csv;charset=utf-8' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(file);
    link.download = '日本酒メニュー_' + store + '.csv';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}

for (const button of document.querySelectorAll('#sake-menu [data-csv]')) {
    const table = button.closest('section').querySelector('table');
    const body = table.tBodies[0];
    button.onclick = () => downloadCsv(table, button.dataset.csv);

    body.addEventListener('click', event => {
        const move = event.target.closest('[data-move]');
        if (!move) return;
        const row = move.closest('tr');
        const up = move.dataset.move === 'up';
        const neighbor = up ? row.previousElementSibling : row.nextElementSibling;
        if (!neighbor) return;

        if (up) neighbor.before(row);
        else neighbor.after(row);

        for (const item of [row, neighbor]) {
            item.querySelector('[data-move="up"]').disabled = !item.previousElementSibling;
            item.querySelector('[data-move="down"]').disabled = !item.nextElementSibling;
        }
        (move.disabled ? row.querySelector('button:enabled') : move).focus({ preventScroll: true });
        row.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
}
