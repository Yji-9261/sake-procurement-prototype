const finder = document.querySelector('#label-viewfinder');
const video = finder.querySelector('video');
const snap = finder.querySelector('[data-snap]');
const message = finder.querySelector('[role=status]');
const upload = document.querySelector('#label-upload');
const submit = upload?.querySelector('button');
const statusText = upload?.querySelector('[role=status]');
const editLink = upload?.querySelector('a');
const candidates = document.querySelector('#label-candidates');
const shots = new Map();
const buttons = document.querySelectorAll('.label-pair button');
let active;

function stopCamera() {
    active = null;
    snap.disabled = true;
    video.srcObject?.getTracks().forEach(track => track.stop());
    video.srcObject = null;
    video.classList.remove('live');
}

function closeCamera() {
    stopCamera();
    finder.close();
}

function showError(text) {
    stopCamera();
    message.textContent = text;
}

async function openCamera(button) {
    const session = { button };
    active = session;
    finder.querySelector('h2').textContent = button.closest('section').querySelector('h2').textContent + 'を撮影';
    message.textContent = 'カメラを起動しています。使用許可を求められたら許可してください。';
    finder.showModal();

    if (!window.isSecureContext) {
        return showError('カメラを使うには、HTTPSのURLまたはlocalhostで開いてください。');
    }
    if (!navigator.mediaDevices?.getUserMedia) {
        return showError('このブラウザではカメラを利用できません。SafariやChromeで開いてください。');
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1600 }, height: { ideal: 1200 } },
        });
        // 使用許可の待機中にキャンセルされた場合は、取得したカメラをすぐに解放する。
        if (active !== session) {
            stream.getTracks().forEach(track => track.stop());
            return;
        }
        stream.getVideoTracks()[0].onended = () => {
            if (active === session) showError('カメラが停止しました。もう一度開いてください。');
        };
        video.srcObject = stream;
        video.classList.add('live');
        await video.play();
        if (active !== session) return;
        message.textContent = '';
        snap.disabled = false;
    } catch (error) {
        if (active !== session) return;
        const reasons = {
            NotAllowedError: 'カメラの使用が許可されていません。ブラウザのサイト設定と端末のカメラ権限を確認してください。',
            NotFoundError: 'カメラが見つかりません。カメラのある端末で開いてください。',
            NotReadableError: 'カメラを使用中のアプリを閉じて、もう一度お試しください。',
        };
        showError(reasons[error.name] ?? 'カメラを起動できませんでした。もう一度お試しください。');
    }
}

snap.onclick = async () => {
    if (!active || !video.videoWidth || !video.videoHeight) return;
    const session = active;
    const { button } = session;
    snap.disabled = true;
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    try {
        canvas.getContext('2d').drawImage(video, 0, 0);
        const jpeg = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.92));
        if (session !== active) return;
        if (!jpeg) return showError('撮影できませんでした。もう一度撮影してください。');
        setPhoto(button, jpeg);
        closeCamera();
    } catch {
        showError('撮影できませんでした。もう一度撮影してください。');
    }
};

const source = document.querySelector('#label-source');


function updateCaptions() {
    for (const button of buttons) {
        const label = button.closest('section').querySelector('h2').textContent;
        const hasPhoto = !button.querySelector('img').hidden;
        const action = source ? (hasPhoto ? '選び直す' : '選ぶ') : (hasPhoto ? '撮り直す' : '撮影');
        button.querySelector('span').textContent = label + 'を' + action;
    }
}

function setPhoto(button, jpeg) {
    const preview = button.querySelector('img');
    if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
    preview.src = URL.createObjectURL(jpeg);
    preview.hidden = false;
    button.querySelector('svg').style.display = 'none';
    shots.set(button.dataset.side, jpeg);
    updateCaptions();
    if (upload) {
        statusText.textContent = '';
        candidates.replaceChildren();
        editLink.hidden = true;
        submit.disabled = shots.size < 2;
    }
}

async function photoJpeg(file) {
    const image = new Image();
    image.src = URL.createObjectURL(file);
    try {
        await image.decode();
        const canvas = document.createElement('canvas');
        const scale = Math.min(1, 2048 / Math.max(image.naturalWidth, image.naturalHeight));
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        const jpeg = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));
        if (!jpeg || jpeg.size > 4096 * 1024) throw new Error();
        return jpeg;
    } finally {
        URL.revokeObjectURL(image.src);
    }
}

if (source) {
    const picker = document.querySelector('#label-files');
    let target;
    async function loadPhotos(files, button) {
        if (!files.length || button.disabled) return;
        if (files.length > 2) {
            statusText.textContent = '写真は2枚まで選択してください。';
            return;
        }
        const wasDisabled = submit.disabled;
        submit.disabled = true;
        buttons.forEach(b => b.disabled = true);
        candidates.inert = true;
        statusText.textContent = '写真を読み込んでいます…';
        try {
            const photos = [];
            for (const file of files) photos.push(await photoJpeg(file));
            photos.forEach((photo, i) => setPhoto(photos.length === 2 ? buttons[i] : button, photo));
        } catch {
            submit.disabled = wasDisabled;
            statusText.textContent = '写真を読み込めません。JPEGやPNGの画像を選び直してください。';
        } finally {
            buttons.forEach(b => b.disabled = false);
            candidates.inert = false;
        }
    }
    source.querySelector('[data-close]').onclick = () => source.close();
    source.querySelector('[data-camera]').onclick = () => {
        source.close();
        openCamera(target);
    };
    source.querySelector('[data-files]').onclick = () => {
        source.close();
        picker.value = '';
        picker.click();
    };
    picker.onchange = () => loadPhotos([...picker.files], target);
    updateCaptions();
    for (const button of buttons) {
        button.onclick = () => {
            target = button;
            const label = button.closest('section').querySelector('h2').textContent;
            source.querySelector('h2').textContent = label + 'の登録方法を選択';
            source.showModal();
        };
        button.ondragover = event => {
            event.preventDefault();
            if (!button.disabled) button.classList.add('drag-over');
        };
        button.ondragleave = () => button.classList.remove('drag-over');
        button.ondrop = event => {
            event.preventDefault();
            button.classList.remove('drag-over');
            loadPhotos([...event.dataTransfer.files], button);
        };
    }
    for (const type of ['dragover', 'drop']) {
        window.addEventListener(type, event => {
            if (event.dataTransfer.types.includes('Files')) event.preventDefault();
        });
    }
} else {
    for (const button of buttons) button.onclick = () => openCamera(button);
}
finder.querySelector('[data-cancel]').onclick = closeCamera;
finder.oncancel = closeCamera;
window.addEventListener('pagehide', closeCamera);
document.addEventListener('visibilitychange', () => {
    if (document.hidden && finder.open) closeCamera();
});

const form = upload ?? document.querySelector('#productForm');
form.addEventListener('formdata', event => {
    for (const [side, jpeg] of shots) {
        event.formData.append(side, jpeg, side + '.jpg');
    }
});

upload?.addEventListener('submit', event => {
    event.preventDefault();
    if (!submit.disabled) sendLabels(upload.action, true);
});

function showCandidates(result) {
    statusText.textContent = '読み取り結果「' + result.name + '」' + (result.candidates.length
        ? ' 登録する銘柄をタップしてください。'
        : ' 似た銘柄が見つかりません。撮り直してください。');
    for (const item of result.candidates) {
        const choice = document.createElement('button');
        choice.type = 'button';
        choice.textContent = ['No.' + item.number, item.name, item.area, item.brewery].filter(Boolean).join('　');
        choice.onclick = () => sendLabels(item.url, false);
        candidates.append(choice);
    }
}

async function sendLabels(url, analyzing) {
    if (analyzing) candidates.replaceChildren();
    const choices = candidates?.querySelectorAll('button');
    choices?.forEach(choice => choice.disabled = true);
    submit.disabled = true;
    buttons.forEach(button => button.disabled = true);
    statusText.textContent = analyzing ? '銘柄を判定しています…' : 'ラベルを登録しています…';
    try {
        const data = new FormData(upload);
        const response = await fetch(url, {
            method: 'POST', body: data, headers: { Accept: 'application/json' },
        });
        const result = await response.json().catch(() => ({}));
        if (response.ok && analyzing && Array.isArray(result.candidates)) {
            showCandidates(result);
            submit.disabled = !result.candidates.length;
            return;
        }
        if (!response.ok || !result.edit) {
            const errors = {
                401: 'ログインし直してください。',
                419: '画面を再読み込みしてください。',
                413: '画像が大きすぎます。撮り直してください。',
                429: 'しばらく待ってから再度お試しください。',
            };
            statusText.textContent = errors[response.status] || result.message || '登録できませんでした。';
            submit.disabled = false;
            return;
        }
        candidates?.replaceChildren();
        statusText.textContent = result.message;
        editLink.href = result.edit;
        editLink.hidden = false;
    } catch {
        statusText.textContent = '通信に失敗しました。登録状況をご確認ください。';
        submit.disabled = false;
    } finally {
        choices?.forEach(choice => choice.disabled = false);
        buttons.forEach(button => button.disabled = false);
    }
}
