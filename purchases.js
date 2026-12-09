const purchaseStore = (() => {
  const key = 'sake-procurement.purchases';

  function read() {
    const stored = localStorage.getItem(key);
    const purchases = stored === null ? [] : JSON.parse(stored);
    if (!Array.isArray(purchases)) throw new Error('Invalid purchase data');
    return purchases;
  }

  function find(purchases, name) {
    return purchases.find(purchase => purchase.name === name);
  }

  function next(purchases) {
    return purchases.reduce((max, purchase) => Math.max(max, purchase.no), 0) + 1;
  }

  async function register(entry) {
    function save() {
      const purchases = read();
      const previous = find(purchases, entry.name);
      const purchase = { ...entry, no: previous?.no ?? next(purchases) };
      purchases.push(purchase);
      localStorage.setItem(key, JSON.stringify(purchases));
      return purchase;
    }

    // Serialize numbering across tabs in browsers that support Web Locks.
    return navigator.locks ? navigator.locks.request(key, save) : save();
  }

  return { read, find, next, register };
})();
