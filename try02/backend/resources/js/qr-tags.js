const sheets = document.querySelector('#qr-sheets');
const download = document.querySelector('#qr-download');
const notice = document.querySelector('#qr-status');
const sizePicker = document.querySelector('#qr-size');
const mm = 72 / 25.4;
const left = 6;
const topMargin = 8.5;

function layout() {
    const columns = Number(sizePicker.querySelector('input:checked').value);
    const width = (210 - 2 * left) / columns;
    const height = width * 35 / 33;
    const rows = Math.floor((297 - 2 * topMargin) / height);
    return { columns, width, height, perPage: columns * rows };
}

// 同じPNGをプレビューとPDFの両方に使用。QRの各セルを整数画素に揃える。
function renderTag(tag) {
    const canvas = document.createElement('canvas');
    const w = canvas.width = 660;
    const h = canvas.height = 700;
    const ctx = canvas.getContext('2d', { alpha: false });
    ctx.fillStyle = 'white';
    ctx.fillRect(0, 0, w, h);
    ctx.strokeStyle = '#aaa';
    ctx.setLineDash([10, 8]);
    ctx.strokeRect(1, 1, w - 2, h - 2);
    ctx.fillStyle = 'black';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = 'bold 52px sans-serif';
    ctx.fillText('No.' + tag.number, w / 2, 53);
    const size = tag.matrix.length;
    const unit = Math.floor(470 / (size + 8));
    const x = Math.floor((w - size * unit) / 2);
    const y = Math.floor((660 - size * unit) / 2);
    tag.matrix.forEach((line, r) => {
        for (let c = 0; c < size; c++) {
            if (line[c] === '1') ctx.fillRect(x + c * unit, y + r * unit, unit, unit);
        }
    });
    const text = Array.from(tag.name);
    ctx.font = 'bold 50px sans-serif';
    if (ctx.measureText(tag.name).width <= w - 36) {
        ctx.fillText(tag.name, w / 2, 618, w - 36);
    } else {
        const split = Math.ceil(text.length / 2);
        ctx.font = 'bold 44px sans-serif';
        ctx.fillText(text.slice(0, split).join(''), w / 2, 591, w - 36);
        ctx.fillText(text.slice(split).join(''), w / 2, 646, w - 36);
    }
    return canvas.toDataURL('image/png');
}

const images = tags.map(renderTag);

function preview() {
    const { columns, perPage } = layout();
    sheets.replaceChildren();
    sheets.style.setProperty('--qr-columns', columns);
    let sheet;
    images.forEach((src, i) => {
        if (i % perPage === 0) {
            sheet = document.createElement('div');
            sheet.className = 'qr-sheet grid aspect-[210/297] min-w-[630px] grid-cols-[repeat(var(--qr-columns),minmax(0,1fr))] content-start bg-white px-[max(18px,2.857143%)] py-[max(25.5px,4.047619%)]';
            sheets.append(sheet);
        }
        const image = new Image();
        image.alt = 'No.' + tags[i].number + ' ' + tags[i].name;
        image.className = 'aspect-[33/35] w-full min-w-0';
    image.src = src;
        sheet.append(image);
    });
    notice.textContent = images.length + '枚 ・ A4縦 ' + sheets.childElementCount + 'ページ';
}

sizePicker.onchange = preview;
preview();
download.disabled = false;
download.onclick = async () => {
    const { columns, width, height, perPage } = layout();
    sizePicker.disabled = download.disabled = true;
    try {
        const pdf = await PDFLib.PDFDocument.create();
        const embedded = new Map();
        let page;
        for (const [i, src] of images.entries()) {
            if (i % perPage === 0) page = pdf.addPage([210 * mm, 297 * mm]);
            if (!embedded.has(src)) embedded.set(src, await pdf.embedPng(src));
            const row = Math.floor((i % perPage) / columns);
            page.drawImage(embedded.get(src), {
                x: (left + i % columns * width) * mm,
                y: (297 - topMargin - (row + 1) * height) * mm,
                width: width * mm, height: height * mm,
            });
        }
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([await pdf.save()], { type: 'application/pdf' }));
        link.download = '日本酒タグ_' + download.dataset.date + '.pdf';
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 60000);
    } catch {
        notice.textContent = 'PDFを作成できませんでした。再読み込みしてください。';
    } finally {
        sizePicker.disabled = download.disabled = false;
    }
};
