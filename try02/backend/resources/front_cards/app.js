const $ = (s) => document.querySelector(s),
  page = $("#page"),
  sheet = $("#sheet"),
  inside = $("#inside");
const key = "sakeTestV1",
  empty = {
    records: [],
    stars: {},
    favorites: {},
    nickname: "",
    effects: true,
    sound: false,
    notify: true,
    size: "中",
  };
let state = empty,
  locked = false,
  tab = "shoot",
  store = "両店",
  drafts = [],
  timer;
try {
  const saved = JSON.parse(localStorage.getItem(key));
  if (saved && saved.version !== 1) throw Error();
  state = { ...empty, ...saved };
} catch {
  locked = true;
}
function toast(msg) {
  clearTimeout(timer);
  (sheet.open ? sheet : document.body).append($("#toast"));
  $("#toast").textContent = msg;
  timer = setTimeout(() => ($("#toast").textContent = ""), 4000);
}
function save(change) {
  if (locked) {
    toast("保存データを読み込めません。元データ保護のため保存を停止しました。");
    return false;
  }
  const next = { ...state, ...change, version: 1 };
  try {
    localStorage.setItem(key, JSON.stringify(next));
    state = next;
    return true;
  } catch {
    toast(
      "保存できませんでした。ブラウザーの空き容量や設定を確認してください。",
    );
    return false;
  }
}
function esc(s) {
  return String(s)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
}
const day = (ts = Date.now()) =>
  new Date(ts + 9 * 3600000).toISOString().slice(0, 10);
const dateText = (ts) => day(ts).replaceAll("-", "/"),
  unique = (a) => [...new Set(a)];
const get = (id) => products.find((p) => p.id === id),
  historyFor = (p) => state.records.filter((r) => r.id === p.id),
  drank = (p) => historyFor(p).length > 0;
const owned = () => products.filter(drank),
  stars = (p) => state.stars[p.id] || 0,
  fav = (p) => !!state.favorites[p.id];
const number = (p) => "No. " + String(p.no).padStart(3, "0");
const price = (o) => o[0] + "cc　¥" + o[1].toLocaleString("ja");
const tag = (s) => `<span class="tag">${s}</span>`;
const btn = (action, label, c = "") =>
  `<button class="${c}" data-do="${esc(action)}">${label}</button>`;
function select(name, values, val, caption) {
  return `<select aria-label="${caption}" data-select="${name}">${values.map((v) => `<option ${v === val ? "selected" : ""}>${esc(v)}</option>`).join("")}</select>`;
}
function photo(p) {
  let src = historyFor(p)
    .filter((r) => r.src)
    .at(-1)?.src;
  if (src) return `<img class="pic" src="${esc(src)}" alt="${p.name}">`;
  if (p.no <= 6)
    return `<span class="pic bottle" style="background-position:${((p.no - 1) % 3) * 50}% ${p.no > 3 ? 100 : 0}%" role="img" aria-label="${p.name}"></span>`;
  return `<span class="pic blank">未撮影</span>`;
}
function row(p, sub, action = "detail") {
  return btn(
    action + ":" + p.id,
    `${photo(p)}<span><b>${p.name}</b><small>${sub}</small></span><i>›</i>`,
    "row",
  );
}
const paths = {
  shoot: "M3 7h5l2-3h4l2 3h5v13H3ZM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0",
  book: "M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14",
  menu: "M5 3h14v18H5ZM9 8h6M9 12h6M9 16h4",
  settings:
    "M3 6h4m4 0h10M3 12h10m4 0h4M3 18h4m4 0h10M11 6a2 2 0 1 1-4 0 2 2 0 1 1 4 0M17 12a2 2 0 1 1-4 0 2 2 0 1 1 4 0M11 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0",
  sun: "M2 16h20M5 20h14M6 16a6 6 0 0 1 12 0M12 3v3M4 7l2 2M20 7l-2 2",
  star: "M12 2l3 7 7 1-5 5 1 7-6-4-6 4 1-7-5-5 7-1Z",
  share: "M4 11v10h16V11M12 15V2m-5 5 5-5 5 5",
};
function icon(id) {
  return `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="${paths[id]}"/></svg>`;
}
const tabs = {
  shoot: "撮影",
  book: "図鑑",
  menu: "メニュー",
  settings: "設定",
};
function render() {
  $("#summary").innerHTML =
    `${icon("book")}<strong>${owned().length}</strong> / ${products.length}種`;
  $("#tabs").innerHTML = Object.entries(tabs)
    .map(
      ([k, v]) =>
        `<button data-tab="${k}" ${k === tab ? 'aria-current="page"' : ""}>${icon(k)}${v}</button>`,
    )
    .join("");
  page.innerHTML =
    { shoot, book, menu, settings }[tab]() +
    "<footer>試作版　・　銘柄、価格、提供状況は見本です</footer>";
}
function go(k) {
  sheet.close();
  tab = k;
  location.hash = tab;
  render();
  window.scrollTo(0, 0);
}
function modal(title, body, keep = false) {
  let y = keep ? sheet.scrollTop : 0;
  $("#sheetTitle").textContent = title;
  inside.innerHTML = body;
  if (!sheet.open) sheet.showModal();
  sheet.scrollTop = y;
}
sheet.addEventListener("close", () => {
  document.body.append($("#toast"));
  $("#toast").textContent = "";
});
sheet.addEventListener("click", (e) => {
  if (e.target === sheet) {
    const r = sheet.getBoundingClientRect();
    if (
      e.clientX < r.left ||
      e.clientX > r.right ||
      e.clientY < r.top ||
      e.clientY > r.bottom
    )
      sheet.close();
  }
});
function menu() {
  return `<h2>今、飲める日本酒</h2><div class="line choices">${["両店", ...shops].map((v) => btn("shop:" + encodeURIComponent(v), esc(v), store === v ? "primary" : "")).join("")}</div><div class="columns">${shops
    .map((s, i) =>
      store === "両店" || s === store
        ? `<section><h3>${esc(s)}</h3>${products
            .filter((p) => p.offers[i])
            .map((p) => row(p, price(p.offers[i]) + " ・ " + p.taste))
            .join("")}</section>`
        : "",
    )
    .join("")}</div>`;
}
function settings() {
  return `<h2>設定</h2><section><label>ニックネーム<input id="nick" maxlength="18" placeholder="18文字まで" value="${esc(state.nickname)}"></label>
${Object.entries({
  effects: "獲得演出",
  sound: "効果音",
  notify: "お気に入りの入荷・提供開始通知を希望",
})
  .map(
    ([k, v]) =>
      `<label class="line">${v}<input type="checkbox" id="${k}" ${state[k] ? "checked" : ""}></label>`,
  )
  .join("")}
<p>通知は希望の保存のみです。記録はこの端末のブラウザーに保存され、データを消去すると失われます。</p>${btn("saveSettings", "設定を保存", "primary wide")}</section>`;
}
let returnView = null;
function detail(p, keep = false) {
  const records = historyFor(p).reverse();
  modal(
    p.name,
    `<div class="product">${photo(p)}<div><small>${number(p)}　${p.pref}</small><h3>${p.brew}</h3>${tag(p.taste)}${tag(p.status)}<p>${p.desc}</p>${p.tags.map(tag).join("")}</div></div>
 ${p.offers.map((o, i) => (o ? `<div class="offer"><b>${esc(shops[i])}</b>　${price(o)}<small>合わせる一品　${o[2]}</small></div>` : "")).join("")}
 <div class="line rating">${[1, 2, 3, 4, 5].map((n) => `<button aria-label="星${n}" data-do="rate:${p.id}:${n}" class="${stars(p) >= n ? "gold" : ""}">★</button>`).join("")}${btn("fav:" + p.id, fav(p) ? "♥ お気に入り" : "♡ お気に入り", fav(p) ? "rose" : "")}</div>
 <small>同じ星で解除。未飲の評価は診断に含めません。</small>
 <h3>飲んだ記録　${records.length}杯</h3>${records.map((r) => `<div class="line offer">${dateText(r.at)}　${esc(r.place || "")}${btn("undo:" + r.batch + ":" + p.id, "1杯取り消す", "link")}</div>`).join("") || "<p>まだ記録がありません。</p>"}
 ${btn("single:" + p.id, "銘柄を共有", "wide")}${returnView ? btn("backView", "一覧に戻る", "link wide") : ""}`,
    keep,
  );
}
const actions = {
  close: () => sheet.close(),
  shop: (v) => {
    store = decodeURIComponent(v);
    go("menu");
  },
  detail: (id) => {
    if (!sheet.open) returnView = null;
    detail(get(id));
  },
  backView: () => returnView?.(),
  fav: (id) => {
    if (save({ favorites: { ...state.favorites, [id]: !fav(get(id)) } })) {
      render();
      detail(get(id), true);
    }
  },
  rate: (id, n) => {
    if (
      save({ stars: { ...state.stars, [id]: stars(get(id)) === +n ? 0 : +n } })
    ) {
      render();
      detail(get(id), true);
    }
  },
  saveSettings: () => {
    if (
      save({
        nickname: $("#nick").value.trim(),
        ...Object.fromEntries(
          ["effects", "sound", "notify"].map((k) => [k, $("#" + k).checked]),
        ),
      })
    )
      toast("設定を保存しました");
  },
  undo: (batch, id) => {
    if (
      !confirm(
        id
          ? "この1杯を取り消しますか？"
          : "直前にまとめて登録した記録を取り消しますか？",
      )
    )
      return;
    const records = state.records.filter(
      (r) => r.batch !== batch || (id && r.id !== id),
    );

    if (save({ records })) {
      render();
      if (id) detail(get(id));
      else sheet.close();
    }
  },
};
const selects = {};
document.addEventListener("click", (e) => {
  const el = e.target.closest("button");
  if (!el) return;
  if (el.dataset.tab) return go(el.dataset.tab);
  if (el.dataset.do) {
    const [action, ...args] = el.dataset.do.split(":");
    actions[action](...args);
  }
});
document.addEventListener("change", (e) => {
  let k = e.target.dataset.select;
  if (k) selects[k](e.target.value);
});
document.addEventListener("DOMContentLoaded", () => {
  const hash = location.hash.slice(1);
  tab = get(hash) ? "book" : Object.hasOwn(tabs, hash) ? hash : "shoot";
  render();
  if (get(hash)) detail(get(hash));
  if (locked) toast("保存データを読み込めません。保存は停止中です。");
});
window.addEventListener("hashchange", () => {
  const k = location.hash.slice(1) || "shoot";
  if (k !== tab && Object.hasOwn(tabs, k)) go(k);
});
document.addEventListener("visibilitychange", () => {
  if (!document.hidden && tab === "shoot") render();
});
