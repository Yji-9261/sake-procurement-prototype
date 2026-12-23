document.querySelector('.inventory-location').addEventListener('formdata', ({ formData }) => {
    if (formData.get('location') === '0') formData.delete('location');
});

document.querySelector('#inventory-filter').addEventListener('formdata', ({ formData }) => {
    const keyword = formData.get('q').trim();
    if (keyword) formData.set('q', keyword);
    else formData.delete('q');
});
