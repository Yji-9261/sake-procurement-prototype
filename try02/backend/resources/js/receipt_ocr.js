const $ = selector => document.querySelector(selector);
const root = $('#ocr');
const busy = $('#busy');
const camera = $('#camera-modal');
const video = camera.querySelector('video');
const form = $('#draft');
const lines = $('#lines');
const details = $('#details');
const headerKeys = ['purchaseDate', 'storeName', 'paymentMethod', 'invoiceNumber', 'notes', 'totalAmount'];
const itemKeys = ['name', 'capacity', 'quantity', 'unitPrice', 'lineTotal'];
let receiptId, image, controller;

function showError(message = '') {
    const alert = $('#ocr-error');
    alert.textContent = message;
    alert.hidden = !message;
    if (message) alert.scrollIntoView({ block: 'center' });
}

async function post(url, body, signal) {
    const headers = {
        Accept: 'application/json, text/event-stream',
        'X-CSRF-TOKEN': form.elements._token.value,
    };
    if (typeof body === 'string') headers['Content-Type'] = 'application/json';
    const response = await fetch(url, { method: 'POST', headers, body, signal });
    if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        if ([401, 419].includes(response.status)) throw Error('ログインし直してください。');
        throw Error(error.error || Object.values(error.errors || {}).flat()[0] ||
            '送信できませんでした（HTTP ' + response.status + '）。');
    }
    return response;
}

// HTTPの受信単位とSSEイベントの境界は一致しない。
async function readReceipt(response) {
    const reader = response.body.pipeThrough(new TextDecoderStream()).getReader();
    let buffer = '';
    let count = 0;
    try {
        while (true) {
            const { done, value } = await reader.read();
            if (done) throw Error('解析が途中で終了しました。再解析してください。');
            const frames = (buffer + value).split(/\r?\n\r?\n/);
            buffer = frames.pop();
            for (const frame of frames) {
                const fields = frame.split(/\r?\n/);
                const type = fields.find(s => s.startsWith('event:'))?.slice(6).trim();
                if (!type) continue;
                const data = JSON.parse(fields.filter(s => s.startsWith('data:')).map(s => s.slice(5)).join('\n'));
                if (type === 'failed') throw Error(data.message);
                if (type === 'complete') return data;
                if (type === 'status') $('#progress').textContent = data.message;
                if (type === 'delta') {
                    count += data.text.length;
                    $('#progress').textContent = '解析結果を受信中（' + count + '文字）';
                }
            }
        }
    } finally {
        reader.cancel().catch(() => {});
    }
}

function updateSum() {
    $('#sum').value = [...lines.querySelectorAll('[name=lineTotal]')]
        .reduce((sum, input) => sum + Number(input.value), 0).toLocaleString('ja-JP') + ' 円';
}

function addLine(item = {}) {
    const fragment = $('#line-template').content.cloneNode(true);
    const row = fragment.querySelector('.item');
    const select = row.querySelector('select');
    const input = key => row.querySelector('[name=' + key + ']');
    for (const key of itemKeys) input(key).value = item[key] ?? '';
    for (const p of products) select.add(new Option('No.' + p.no + ' ' + p.name + ' ' + p.capacity + 'ml', p.id));

    function autoSelect() {
        const found = products.filter(p => p.name === input('name').value.trim() &&
            Number(p.capacity) === Number(input('capacity').value));
        select.value = found.length === 1 ? String(found[0].id) : '';
    }
    select.onchange = () => {
        const product = products.find(p => String(p.id) === select.value);
        if (product) {
            input('name').value = product.name;
            input('capacity').value = product.capacity;
        }
    };
    input('name').oninput = input('capacity').oninput = autoSelect;
    autoSelect();
    row.querySelector('[data-remove]').onclick = () => {
        if (!confirm('削除しますか？')) return;
        row.remove();
        updateSum();
    };
    lines.append(fragment);
    updateSum();
}

function draft() {
    const data = { id: receiptId };
    for (const key of headerKeys) data[key] = form.elements[key].value;
    data.items = [...lines.querySelectorAll('.item')].map(row => {
        return Object.fromEntries([...itemKeys, 'sakeId'].map(key => [key, row.querySelector('[name=' + key + ']').value]));
    });
    return data;
}

$('#add').onclick = () => addLine();
lines.addEventListener('input', updateSum);
$('#csv').onclick = () => {
    const data = draft();
    const rows = [['購入日', '購入店舗名', '支払い方法', 'インボイス番号', '備考', '合計金額', '銘柄名', '容量(ml)', '本数', '単価', '合計価格']];
    for (const item of data.items) rows.push([...headerKeys.map(k => data[k]), ...itemKeys.map(k => item[k])]);
    const quote = value => '"' + value.replace(/^\s*[=+@-]/, "'$&").replaceAll('"', '""') + '"';
    const csv = rows.map(row => row.map(quote).join(',')).join('\r\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }));
    link.download = 'receipt.csv';
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
};

function encodeJpeg(source, width, height) {
    const scale = Math.min(1, 1600 / Math.max(width, height), 1200 / Math.min(width, height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
    return new Promise((resolve, reject) => {
        canvas.toBlob(blob => blob ? resolve(blob) : reject(Error('画像を変換できません。')), 'image/jpeg', 0.8);
    });
}

async function compressFile(file) {
    const bitmap = await createImageBitmap(file);
    try {
        const jpeg = await encodeJpeg(bitmap, bitmap.width, bitmap.height);
        return jpeg.size < file.size ? jpeg : file;
    } finally {
        bitmap.close();
    }
}

async function analyze(file, prepared = false, started = performance.now()) {
    if (!file || file.type !== 'image/jpeg' || file.size > 5 * 1024 ** 2) {
        return showError('5MB以下のJPEG画像を使用してください。');
    }
    if (receiptId && !confirm('編集中の明細を破棄して新しい画像を解析しますか？')) return;
    receiptId = null;
    showError();
    image = file;
    const preview = $('#preview');
    if (preview.src) URL.revokeObjectURL(preview.src);
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
    $('#hint').hidden = true;
    details.hidden = details.disabled = true;
    $('#empty').hidden = false;
    lines.replaceChildren();
    $('#retry').hidden = true;
    $('#ocr-time').hidden = true;
    controller = new AbortController();
    $('#abort').hidden = false;
    $('#progress').textContent = '画像を準備中…';
    busy.showModal();
    try {
        if (!prepared && typeof createImageBitmap === 'function') {
            image = await compressFile(file).catch(() => file);
        }
        $('#progress').textContent = '画像を送信中…';
        const body = new FormData();
        body.append('image', image, 'receipt.jpg');
        const result = await readReceipt(await post(root.dataset.analyze, body, controller.signal));
        for (const key of headerKeys) form.elements[key].value = result.data[key] ?? '';
        for (const item of result.data.items) addLine(item);
        if (!lines.children.length) throw Error('商品が見つかりません。撮り直してください。');
        receiptId = result.id;
        $('#empty').hidden = true;
        details.hidden = details.disabled = false;
        const elapsed = Math.round(performance.now() - started);
        $('#ocr-time').textContent = '処理時間 ' + (elapsed / 1000).toFixed(1) + ' 秒';
        $('#ocr-time').hidden = false;
        console.info('Receipt OCR', { bytes: image.size, ...result.timing, totalMs: elapsed });
    } catch (error) {
        $('#retry').hidden = false;
        showError(controller.signal.aborted ? '解析をキャンセルしました。' :
            error instanceof TypeError ? '通信できませんでした。再解析してください。' : error.message);
    } finally {
        controller = null;
        busy.close();
    }
}

busy.oncancel = event => {
    event.preventDefault();
    controller?.abort();
};
$('#abort').onclick = () => controller?.abort();
$('#retry').onclick = () => analyze(image, true);
$('#choose-image').onclick = () => $('#file-input').click();
$('#file-input').onchange = event => {
    const file = event.target.files[0];
    event.target.value = '';
    if (file) analyze(file);
};

form.onsubmit = async event => {
    event.preventDefault();
    if (!receiptId || busy.open || !confirm('この内容でストックに入荷しますか？')) return;
    showError();
    $('#progress').textContent = '入荷を保存中…';
    $('#abort').hidden = true;
    busy.showModal();
    try {
        const response = await post(root.dataset.store, JSON.stringify(draft()));
        const result = await response.json();
        receiptId = null;
        details.disabled = true;
        alert(result.message);
        location.replace(root.querySelector('.back').href);
    } catch (error) {
        showError(error instanceof TypeError || error instanceof SyntaxError ?
            '保存結果を確認できません。同じ内容で再度確定してください。' : error.message);
    } finally {
        busy.close();
    }
};

let cameraSession = 0;
function stopCamera() {
    cameraSession++;
    video.srcObject?.getTracks().forEach(track => track.stop());
    video.srcObject = null;
    $('#snap').disabled = true;
    camera.close();
}
async function openCamera() {
    showError();
    const session = ++cameraSession;
    camera.showModal();
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1600 }, height: { ideal: 1200 } },
        });
        if (session !== cameraSession) return stream.getTracks().forEach(track => track.stop());
        video.srcObject = stream;
        await video.play();
        if (session === cameraSession) $('#snap').disabled = false;
    } catch {
        if (session !== cameraSession) return;
        stopCamera();
        showError('カメラを起動できません。HTTPSとカメラの許可を確認するか、画像を選択してください。');
    }
}
$('#snap').onclick = async () => {
    const started = performance.now();
    try {
        const jpeg = encodeJpeg(video, video.videoWidth, video.videoHeight);
        stopCamera();
        await analyze(await jpeg, true, started);
    } catch {
        stopCamera();
        showError('撮影できませんでした。再撮影してください。');
    }
};
camera.oncancel = $('#close-camera').onclick = stopCamera;
window.addEventListener('pagehide', stopCamera);
$('#open-camera').onclick = openCamera;
if (root.dataset.mode === 'camera') openCamera();
