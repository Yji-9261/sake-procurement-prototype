const defaults = {
  tried: "すべての記録",
  shop: "全店舗",
  status: "全販売状態",
  region: "全地方",
  feature: "全特徴",
  order: "番号順",
  heart: false,
  areas: [],
  brew: "",
};
let filters = { ...defaults },
  collectionMode = "map",
  brewOrder = "獲得優先",
  brewState = "全酒蔵";
const fields = {
  tried: ["収集状態", defaults.tried, "飲んだ", "未飲", "1か月以内"],
  shop: ["提供店舗", defaults.shop, ...shops],
  status: ["販売状態", defaults.status, ...statuses],
  region: ["地方", defaults.region, ...Object.keys(regions)],
  feature: ["特徴", defaults.feature, ...axes],
  order: ["並び順", defaults.order, "評価高い順", "評価低い順"],
};
function filterControls(keys) {
  return `<div class="filters">${keys.map((k) => select(k, fields[k].slice(1), filters[k], fields[k][0])).join("")}</div>`;
}
function filterChange() {
  render();
  if (sheet.open) collection(collectionMode, true);
}
for (const k in fields)
  selects[k] = (v) => {
    filters[k] = v;
    if (k === "region") {
      filters.areas = [];
      filters.brew = "";
    }
    if (k === "status" && statuses.slice(1).includes(v))
      filters.shop = defaults.shop;
    if (k === "shop" && shops.includes(v)) filters.status = statuses[0];
    filterChange();
  };
const areaOptions = () =>
  filters.region === defaults.region
    ? prefs
    : regions[filters.region].split(" ");
const collected = () => unique(owned().map((p) => p.pref));
const brewery = (p) => p.pref + " ・ " + p.brew;
function filtered() {
  const f = filters;
  return products
    .filter((p) => {
      const last = historyFor(p).at(-1),
        recent =
          last && Date.parse(day()) - Date.parse(day(last.at)) < 30 * 86400000;
      return (
        (f.tried === defaults.tried ||
          [!!last, !last, recent][fields.tried.indexOf(f.tried) - 2]) &&
        (f.shop === defaults.shop || p.offers[shops.indexOf(f.shop)]) &&
        (f.status === defaults.status || p.status === f.status) &&
        (!f.heart || fav(p)) &&
        areaOptions().includes(p.pref) &&
        (!f.areas.length || f.areas.includes(p.pref)) &&
        (f.feature === defaults.feature || p.tags.includes(f.feature)) &&
        (!f.brew || brewery(p) === f.brew)
      );
    })
    .sort((a, b) =>
      f.order === defaults.order
        ? a.no - b.no
        : f.order === "評価高い順"
          ? stars(b) - stars(a)
          : (stars(a) || 6) - (stars(b) || 6),
    );
}
function book() {
  const list = filtered(),
    last = state.records.at(-1);
  const active = Object.keys(fields)
    .filter((k) => filters[k] !== defaults[k])
    .map((k) => filters[k])
    .concat(filters.areas, filters.brew, filters.heart ? "お気に入り" : "")
    .filter(Boolean);
  const expanded = $("#more")?.open;
  return `<section class="counts"><h2>${esc(state.nickname || "わたし")}の日本酒図鑑</h2><p><strong>${owned().length}</strong> / ${products.length}種類　<strong>${state.records.length}</strong> 杯</p><progress value="${owned().length}" max="${products.length}"></progress></section>
 <div class="tools">${btn("map", "都道府県マップ")}${btn("brew", "酒蔵別コレクション")}${btn("share", "収集記録を共有")}${btn("traits", "あなたの好み")}</div>
 <div class="line"><h3>カード一覧　${list.length}件</h3>${select("size", ["大", "中", "小"], state.size, "カードサイズ")}</div>
 ${filterControls(["tried", "shop", "status"])}
 <details id="more" ${expanded ? "open" : ""}><summary>その他の絞り込み・並べ替え</summary>${filterControls(["region", "feature", "order"])}${btn("map", "都道府県を選択")} ${heartButton()}</details>
 ${active.length ? `<div>${active.map(tag).join("")}${btn("clear", "条件を解除", "link")}</div>` : ""}
 <div class="grid" data-size="${state.size}">${list.map((p) => btn("detail:" + p.id, `${photo(p)}<div><small>${number(p)} ${fav(p) ? "♥" : ""}</small><b>${p.name}</b><small>${p.pref} ・ ${p.taste}</small><small class="gold">${stars(p) ? "★".repeat(stars(p)) : "未評価"}</small>${tag(drank(p) ? historyFor(p).length + "杯" : "未飲")}${tag(p.status)}${p.offers.some(Boolean) ? "<small>" + shops.filter((_, i) => p.offers[i]).map(esc).join("・") + "</small>" : ""}</div>`, "card")).join("") || "<p>該当する銘柄はありません。</p>"}</div>
 ${last ? btn("undo:" + last.batch, "直前の登録をまとめて取り消す", "wide") : ""}`;
}
selects.size = (v) => {
  if (save({ size: v })) render();
};
function heartButton() {
  return btn(
    "heart",
    filters.heart ? "♥ お気に入りのみ" : "♡ お気に入りのみ",
    filters.heart ? "primary" : "",
  );
}
function collection(mode, keep = false) {
  collectionMode = mode;
  const map = mode === "map",
    done = collected(),
    brews = unique(owned().map(brewery));
  const list = filtered();
  const groups = unique(list.map(brewery))
    .map((name) => ({
      name,
      items: list.filter((p) => brewery(p) === name),
      has: brews.includes(name),
    }))
    .filter(
      (g) => brewState === "全酒蔵" || g.has === (brewState === "獲得済み"),
    )
    .sort((a, b) =>
      brewOrder === "獲得優先"
        ? Number(b.has) - Number(a.has)
        : brewOrder === "銘柄数順"
          ? b.items.length - a.items.length
          : brewOrder === "産地順"
            ? prefs.indexOf(a.items[0].pref) - prefs.indexOf(b.items[0].pref)
            : a.items[0].brew.localeCompare(b.items[0].brew, "ja"),
    );
  modal(
    map ? "都道府県マップ" : "酒蔵別コレクション",
    `<h3>${map ? done.length + " / 47 都道府県" : brews.length + " / " + unique(products.map(brewery)).length + " 酒蔵"}</h3>
 <p>緑は収集済み。県を複数選んで絞り込めます。</p>
 ${filterControls(["region", "tried", "status", "order"])}${heartButton()} ${btn("clear", "条件を解除", "link")}
 <div class="tiles">${areaOptions()
   .map((pref) =>
     btn(
       "pref:" + pref,
       (filters.areas.includes(pref) ? "✓" : "") +
         pref.replace(/[都府県]$/, ""),
       (done.includes(pref) ? "primary " : "") +
         (filters.areas.includes(pref) ? "selected" : ""),
     ),
   )
   .join("")}</div>
 ${map ? btn("apply", "該当する銘柄を見る（" + list.length + "件）", "wide primary") : `<div class="filters">${select("brewState", ["全酒蔵", "獲得済み", "未獲得"], brewState, "酒蔵の獲得状態")}${select("brewOrder", ["獲得優先", "名称順", "産地順", "銘柄数順"], brewOrder, "酒蔵の順番")}</div>${groups.map((g) => btn("group:" + g.items[0].id, (g.has ? "◆ " : "") + g.name + "　" + g.items.length + "種", "wide")).join("") || "<p>該当する酒蔵はありません。</p>"}`}`,
    keep,
  );
}
selects.brewState = (v) => {
  brewState = v;
  collection("brew", true);
};
selects.brewOrder = (v) => {
  brewOrder = v;
  collection("brew", true);
};
Object.assign(actions, {
  heart: () => {
    filters.heart = !filters.heart;
    filterChange();
  },
  clear: () => {
    filters = { ...defaults };
    brewState = "全酒蔵";
    brewOrder = "獲得優先";
    filterChange();
  },
  map: () => {
    filters.brew = "";
    render();
    collection("map");
  },
  brew: () => {
    filters.brew = "";
    render();
    collection("brew");
  },
  pref: (v) => {
    filters.brew = "";
    filters.areas = filters.areas.includes(v)
      ? filters.areas.filter((x) => x !== v)
      : [...filters.areas, v];
    filterChange();
  },
  apply: () => {
    sheet.close();
    render();
    $(".grid").scrollIntoView();
  },
  group: (id) => {
    filters.brew = brewery(get(id));
    actions.apply();
  },
});
function analysisText() {
  const rated = owned().filter(stars);
  const top = traits()
    .filter((t) => t.like >= 75)
    .sort((a, b) => b.like - a.like)[0];
  if (!owned().length)
    return ["記録はまだありません", "最初の一杯を登録してみましょう。"];
  if (!rated.length)
    return ["飲んだ銘柄の傾向", "星を付けると評価の傾向も表示されます。"];
  return [
    (top ? top.name + "派" : "好みを探索中") +
      (rated.length < 3 ? "（暫定）" : ""),
    top
      ? "「" + top.name + "」の特徴を持つ銘柄に高い評価を付けています。"
      : "いろいろな銘柄に星を付けてみましょう。",
  ];
}
function drawChart(ctx, cx, cy, r) {
  const data = traits();
  const point = (i, k) => [
    cx + r * k * Math.sin((i * 2 * Math.PI) / 7),
    cy - r * k * Math.cos((i * 2 * Math.PI) / 7),
  ];
  function path(points, color, dash = false, close = true) {
    ctx.beginPath();
    points.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
    if (close) ctx.closePath();
    ctx.setLineDash(dash ? [9, 7] : []);
    ctx.lineWidth = color === "#d4d9ce" ? 2 : 5;
    ctx.strokeStyle = color;
    ctx.stroke();
  }
  for (let k = 1; k <= 4; k++)
    path(
      data.map((t, i) => point(i, k / 4)),
      "#d4d9ce",
    );
  data.forEach((t, i) =>
    path([[cx, cy], point(i, 1)], "#d4d9ce", false, false),
  );
  path(
    data.map((t, i) => point(i, t.ratio / 100)),
    "#a16b24",
    true,
  );
  data.forEach((t, i) => {
    const [x, y] = point(i, 1.28);
    ctx.fillStyle = "#163b34";
    ctx.font = "bold 30px sans-serif";
    ctx.fillText(t.name, x, y);
    ctx.font = "26px sans-serif";
    ctx.fillText(t.like === null ? "未評価" : t.like + "点", x, y + 34);
    if (t.like === null) return;
    const a = point(i, t.like / 100),
      next = data[(i + 1) % 7];
    if (next.like !== null)
      path([a, point(i + 1, next.like / 100)], "#12695b", false, false);
    ctx.beginPath();
    ctx.arc(...a, 8, 0, 2 * Math.PI);
    ctx.fillStyle = "#12695b";
    ctx.fill();
  });
}
function canvas(h) {
  const c = document.createElement("canvas");
  c.width = 1080;
  c.height = h;
  const ctx = c.getContext("2d");
  ctx.fillStyle = "#fcf8ed";
  ctx.fillRect(0, 0, 1080, h);
  ctx.textAlign = "center";
  return ctx;
}
function print(ctx, str, y, size = 44, color = "#163b34") {
  ctx.fillStyle = color;
  ctx.font = "bold " + size + "px serif";
  ctx.fillText(str, 540, y, 950);
}
function profile(ctx, y) {
  const [title, summary] = analysisText();
  print(ctx, title, y, 54);
  print(ctx, summary, y + 60, 32);
  drawChart(ctx, 540, y + 420, 226);
  print(
    ctx,
    "緑の実線・点　平均評価　　金の破線　飲んだ銘柄の割合",
    y + 795,
    31,
  );
}
function chart() {
  modal(
    "あなたの好み",
    '<div id="art"></div><p>未評価の軸は線をつなぎません。星1は0点、星5は100点です。</p>' +
      btn("share", "収集記録を共有", "primary wide"),
  );
  const ctx = canvas(900);
  profile(ctx, 65);
  $("#art").append(ctx.canvas);
}
let shareText = "";
function shareCard(include = true) {
  const ctx = canvas(include ? 1920 : 1350),
    n = owned().length,
    count = state.records.length,
    done = collected(),
    brews = unique(owned().map(brewery)).length;
  print(ctx, shops.join("　・　"), 95, 36, "#95703d");
  print(ctx, (state.nickname || "わたし") + "の日本酒図鑑", 200, 64);
  print(ctx, `${n} 種類　／　${count} 杯`, 330, 82);
  print(ctx, `${done.length} 都道府県　・　${brews} 酒蔵`, 425, 48);
  prefs.forEach((v, i) => {
    const x = 76 + (i % 7) * 134,
      y = 490 + Math.floor(i / 7) * (include ? 75 : 100);
    ctx.fillStyle = done.includes(v) ? "#1b5748" : "#e7e6da";
    ctx.fillRect(x, y, 122, include ? 64 : 86);
    ctx.fillStyle = done.includes(v) ? "white" : "#53625c";
    ctx.font = "32px sans-serif";
    ctx.fillText(
      v.replace(/[都府県]$/, ""),
      x + 61,
      y + (include ? 44 : 54),
      114,
    );
  });
  if (include) profile(ctx, 1090);
  else print(ctx, "日本酒図鑑　・　" + dateText(Date.now()), 1280, 32);
  shareText =
    `${state.nickname || "わたし"}の日本酒図鑑　${n}種類・${count}杯　${done.length}都道府県・${brews}酒蔵` +
    (include ? "　" + analysisText().join(" ") : "");
  modal(
    "収集記録を共有",
    `<label><input id="include" type="checkbox" ${include ? "checked" : ""}> 好みを掲載する</label><div id="art"></div><a class="primary wide" download="日本酒図鑑.png" href="${ctx.canvas.toDataURL()}">画像を保存</a>${btn("copy", "共有文をコピー", "wide")}`,
  );
  $("#art").append(ctx.canvas);
  $("#include").onchange = (e) => shareCard(e.target.checked);
}
Object.assign(actions, {
  traits: chart,
  share: () => shareCard(),
  copy: async () => {
    try {
      await navigator.clipboard.writeText(shareText);
      toast("コピーしました");
    } catch {
      prompt("共有文をコピーしてください", shareText);
    }
  },
  single: (id) => {
    const p = get(id);
    shareText = [
      p.name,
      p.pref,
      p.brew,
      p.desc,
      stars(p) ? "★".repeat(stars(p)) : "",
    ].join(" ");
    modal(
      "銘柄を共有",
      `<p>${shareText}</p>${btn("copy", "共有文をコピー", "primary wide")}`,
    );
  },
});
