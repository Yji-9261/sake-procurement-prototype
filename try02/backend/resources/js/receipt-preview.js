const preview = document.getElementById('receipt-preview');
const error = document.getElementById('receipt-error');

for (const input of document.querySelectorAll('.arrival-options input[type="file"]')) {
    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;

        input.value = '';
        error.textContent = '';
        preview.hidden = true;
        preview.src = URL.createObjectURL(file);
    });
}

preview.onload = () => {
    URL.revokeObjectURL(preview.src);
    preview.hidden = false;
};

preview.onerror = () => {
    URL.revokeObjectURL(preview.src);
    error.textContent = '画像を表示できません。別の画像を選んでください。';
};
