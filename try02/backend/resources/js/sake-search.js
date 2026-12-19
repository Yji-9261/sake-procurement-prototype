const search = document.getElementById('sake-search');
const noMatches = document.getElementById('no-matches');
const normalize = text => text.normalize('NFKC').toLowerCase().trim();
const products = Array.from(document.querySelectorAll('#products .row'), row => ({
    row,
    name: normalize(row.querySelector('.productName').textContent),
}));

function filterProducts() {
    const keyword = normalize(search.value);
    for (const { row, name } of products) {
        row.hidden = !name.includes(keyword);
    }
    noMatches.hidden = !products.length || products.some(({ row }) => !row.hidden);
}

search.value = new URLSearchParams(location.search).get('q') ?? '';
search.addEventListener('input', filterProducts);
window.addEventListener('pageshow', filterProducts);
filterProducts();

for (const form of document.querySelectorAll('.inventory-location, #columns')) {
    form.addEventListener('formdata', event => {
        if (event.formData.get('location') === '0') event.formData.delete('location');
        if (search.value.trim()) event.formData.set('q', search.value.trim());
    });
}
