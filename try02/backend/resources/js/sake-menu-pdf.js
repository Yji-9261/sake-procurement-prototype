// A4横。端末の日本語フォントで約305dpiの原稿を作り、1ページずつPDF化する。
async function downloadMenuPdf(rows, store, note, beforeDownload) {
    const { PDFDocument } = window.PDFLib;
    const pdf = await PDFDocument.create();
    const title = '日本酒メニュー_' + store;
    pdf.setTitle(title);

    const mm = 12;
    const canvas = document.createElement('canvas');
    canvas.width = 297 * mm;
    canvas.height = 210 * mm;
    const ctx = canvas.getContext('2d', { alpha: false });
    const widths = [13, 41, 15, 111, 29, 15, 15].map(width => width * mm);
    const left = (canvas.width - widths.reduce((a, b) => a + b)) / 2;
    const right = canvas.width - left;
    const top = 9 * mm;
    const header = 5 * mm;
    const baseHeight = 77;
    const padding = 9;
    // 2行までは通常の行高に収め、3行以上で行を広げる。
    const lineHeight = 33;
    const verticalPadding = 5;
    const labels = ['', '銘柄', '生産地', '特徴', 'おすすめ料理', 'グラス', '1合'];
    const family = '"Hiragino Mincho ProN", "Yu Mincho", "Noto Serif JP", "MS Mincho", serif';
    const font = (size, bold = false) => (bold ? 'bold ' : '') + size + 'px ' + family;
    const styles = [font(32), font(36, true), font(35, true), font(29), font(28), font(32), font(32)];
    const compact = [font(28), font(29, true), font(29, true), font(29), font(28), font(28), font(28)];
    ctx.textBaseline = 'middle';

    // 禁則文字を次の行頭へ送りにくくし、短い超過はわずかに詰める。
    function wrap(text, width, face) {
        ctx.font = face;
        const lines = [];
        for (const paragraph of text.split(/\r?\n/)) {
            let line = '';
            let length = 0;
            for (const char of paragraph) {
                const size = ctx.measureText(char).width;
                if (line && length + size > width * 1.08 && !/[、。）」』！？]/u.test(char)) {
                    lines.push(line);
                    line = '';
                    length = 0;
                }
                line += char;
                length += size;
            }
            lines.push(line);
        }
        return lines;
    }

    const notes = note ? wrap(note, right - left, font(25)) : [];
    const start = top + header;
    const bottom = Math.min(start + 28 * baseHeight, canvas.height - 8 * mm - notes.length * 33 - 16);
    let y;

    function line(x1, y1, x2, y2, weight = 3) {
        ctx.lineWidth = weight;
        ctx.beginPath();
        ctx.moveTo(x1, y1);
        ctx.lineTo(x2, y2);
        ctx.stroke();
    }

    function beginPage() {
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = ctx.strokeStyle = '#111';
        ctx.font = font(26);
        ctx.textAlign = 'left';
        let x = left;
        for (const [i, label] of labels.entries()) {
            ctx.fillText(label, x + padding, top + header / 2, widths[i] - 2 * padding);
            x += widths[i];
        }
        line(left, top, left + widths[0], start);
        line(left, start, right, start, 4);
        y = start;
    }

    async function finishPage() {
        let x = left;
        for (const width of widths.slice(0, -1)) {
            x += width;
            line(x, top, x, y, 4);
        }
        ctx.lineWidth = 5;
        ctx.strokeRect(left, top, right - left, y - top);
        ctx.font = font(25);
        ctx.textAlign = 'right';
        notes.forEach((text, i) => ctx.fillText(text, right, y + 35 + i * 33, right - left));

        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.98));
        const image = await pdf.embedJpg(await blob.arrayBuffer());
        const page = pdf.addPage([297 * 72 / 25.4, 210 * 72 / 25.4]);
        page.drawImage(image, { x: 0, y: 0, ...page.getSize() });
    }

    function drawRow(cells, offset, count, height) {
        let x = left;
        for (const [i, cell] of cells.entries()) {
            const width = widths[i];
            const lines = cell.slice(offset, offset + count);
            ctx.save();
            ctx.beginPath();
            ctx.rect(x, y, width, height);
            ctx.clip();
            ctx.font = cell.length > 1 ? compact[i] : styles[i];
            ctx.textAlign = i === 0 ? 'center' : 'left';
            for (const [j, text] of lines.entries()) {
                const middle = y + height / 2 + (j - (lines.length - 1) / 2) * lineHeight;
                if (i === 0 && /^\d+$/.test(text)) {
                    ctx.beginPath();
                    ctx.arc(x + width / 2, middle, 23, 0, 2 * Math.PI);
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.fillText(text, x + width / 2, middle, 38);
                } else {
                    ctx.fillText(text, x + (i === 0 ? width / 2 : padding), middle, width - padding * 2);
                }
            }
            ctx.restore();
            x += width;
        }
        y += height;
        line(left, y, right, y);
    }

    beginPage();
    const maxLines = Math.floor((bottom - start - 2 * verticalPadding) / lineHeight);
    for (const row of rows) {
        const features = [row.flavor, row.comment].filter(Boolean).join('　');
        const values = [row.number, row.name, row.area_name, features, row.food_pairing, row.glass_price, row.go_price];
        const cells = values.map((text, i) => {
            const width = widths[i] - 2 * padding;
            if (i >= 5 || (i === 0 && /^\d+$/.test(text))) return [text];
            return wrap(text, width, styles[i]);
        });
        const lines = Math.max(...cells.map(cell => cell.length));
        for (let offset = 0; offset < lines; offset += maxLines) {
            const count = Math.min(lines - offset, maxLines);
            const height = Math.max(baseHeight, count * lineHeight + 2 * verticalPadding);
            if (y + height > bottom) {
                await finishPage();
                beginPage();
            }
            drawRow(cells, offset, count, height);
        }
    }
    await finishPage();
    const file = new Blob([await pdf.save()], { type: 'application/pdf' });
    await beforeDownload();
    const link = document.createElement('a');
    link.href = URL.createObjectURL(file);
    link.download = title + '.pdf';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
    return pdf.getPageCount();
}
