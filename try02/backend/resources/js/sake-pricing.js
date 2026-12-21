// PHPのSakeName::normalizeと同じく幅と空白だけを正規化する。
function sakeKey(name) {
    return name.replace(/[\s\u0085]+/gu, '').replace(/[\uFF01-\uFFEF]+/gu, part => part.normalize('NFKC'));
}

const byName = new Map(products.map(product => [sakeKey(product.name), product]));

function watchPrices(volume, retail, output) {
    function update() {
        const ml = volume.valueAsNumber;
        const yen = retail.valueAsNumber;
        const known = ml > 0 && yen >= 0 && volume.validity.valid && retail.validity.valid;
        const price = size => known ? Math.ceil(yen * size / ml).toLocaleString('ja-JP') + '円' : '—';
        output.textContent = '定価グラス（80ml） ' + price(80) + '　定価1合（180ml） ' + price(180);
    }
    volume.addEventListener('input', update);
    retail.addEventListener('input', update);
    update();
}
