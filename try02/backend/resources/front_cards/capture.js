function shoot() {
  const today = state.records.filter((r) => day(r.at) === day());
  const choice = (k, i, title, sub) =>
    btn(
      k,
      `${icon(i)}<span><b>${title}</b><small>${sub}</small></span><i>›</i>`,
      "row pick",
    );
  return `<section class="hero"><small>ラベルから図鑑へ</small><h2>日本酒を記録する</h2>
 ${btn("camera", icon("shoot") + " QRを読み取る", "snap")}
 <div>${btn("album", "画像を選ぶ", "link")}${btn("demo", "見本で試す", "link")}</div></section>
 ${
   drafts.length
     ? `<section><h3>登録候補　${drafts.length}杯</h3>${drafts.map((d) => btn("remove:" + d.id, `${d.src ? `<img class="pic" src="${d.src}" alt="">` : photo(get(d.id))}<b>${get(d.id).name}</b><small>取り除く</small>`, "row")).join("")}
 <label>飲んだ店舗　${select("place", ["指定なし", ...shops], place, "飲んだ店舗")}</label>${btn("register", "まとめて登録する", "primary wide")}</section>`
     : ""
 }
 <div class="columns">${choice("quiz", "sun", "今日の気分で選ぶ", "日替わりの5問で、今夜の一本を")}
 ${choice("recommend", "star", "あなたに合う日本酒を選ぶ", "飲んだ記録と星評価からご提案")}</div>
 <section><div class="line"><h3>今日集めた日本酒</h3>${tag(unique(today.map((r) => r.id)).length + "種 ・ " + today.length + "杯")}</div>
 ${
   unique(today.map((r) => r.id))
     .map((id) => row(get(id), today.filter((r) => r.id === id).length + "杯"))
     .join("") || "<p>最初の一杯を撮影してみましょう。</p>"
 }</section>
 ${btn("share", icon("share") + " 収集記録を共有", "wide")}`;
}
let place = "指定なし",
  pending = null;
selects.place = (v) => (place = v);
function blocked(id) {
  return (
    drafts.some((d) => d.id === id) ||
    state.records.some((r) => r.id === id && Date.now() - r.at < 600000)
  );
}
function check(id, src = "") {
  if (blocked(id)) {
    toast("登録候補にあるか、10分以内に登録した銘柄です。");
    return;
  }
  const p = get(id);
  pending = { id, src };
  modal(
    "この銘柄で合っていますか？",
    `<div class="center">${src ? `<img class="pic" src="${src}" alt="撮影したラベル">` : photo(p)}<h3>${p.name}</h3><p>${p.pref}　${p.brew}</p></div>${btn("add", "登録候補に追加", "primary wide")}${btn("close", "キャンセル", "wide")}`,
  );
}
Object.assign(actions, {
  camera: () => $("#camera").click(),
  album: () => $("#album").click(),
  demo: () =>
    modal(
      "見本で試す",
      "<p>見本も図鑑に記録されます。図鑑から取り消せます。</p>" +
        products
          .slice(0, 6)
          .map((p) => row(p, p.pref, "sample"))
          .join(""),
    ),
  sample: (id) => check(id),
  add: () => {
    drafts.push(pending);
    pending = null;
    sheet.close();
    render();
  },
  remove: (id) => {
    drafts = drafts.filter((d) => d.id !== id);
    render();
  },
  register: () => {
    const at = Date.now(),
      batch = String(at),
      before = owned();
    const records = drafts.map((d) => {
      return {
        id: d.id,
        src: d.src,
        at,
        batch,
        place: place === "指定なし" ? "" : place,
      };
    });
    if (!save({ records: state.records.concat(records) })) return;
    const medals = [];
    for (const [label, field] of [
      ["都道府県", (p) => p.pref],
      ["酒蔵", brewery],
    ]) {
      const gained = unique(owned().map(field)).filter(
        (v) => !before.some((p) => field(p) === v),
      );
      if (gained.length)
        medals.push("新しい" + label + "　" + gained.join("・"));
    }
    if (records.length >= 3) medals.push("三種飲み比べ");
    drafts = [];
    render();
    if (state.effects && medals.length) {
      modal(
        "図鑑に加わりました",
        `<div class="center"><div class="medal">祝</div><h3>${records.length}杯を登録</h3>${medals.map((s) => `<p>${s}</p>`).join("")}</div>${btn("share", "収集記録を共有", "primary wide")}${btn("close", "閉じる", "wide")}`,
      );
    } else toast(records.length + "杯を登録しました");
    if (state.sound && window.AudioContext) {
      const audio = new AudioContext(),
        osc = audio.createOscillator(),
        gain = audio.createGain();
      osc.frequency.value = 784;
      gain.gain.value = 0.12;
      gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + 0.6);
      osc.connect(gain).connect(audio.destination);
      osc.onended = () => audio.close();
      osc.start();
      osc.stop(audio.currentTime + 0.65);
    }
  },
});
function resize(image, max) {
  const canvas = document.createElement("canvas"),
    scale = Math.min(
      1,
      max / Math.max(image.naturalWidth, image.naturalHeight),
    );
  canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
  canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
  canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);
  return canvas;
}
const normalizeLabel = (s) =>
  s.normalize("NFKC").replace(/[\s\p{P}\p{S}]/gu, "");
function matchLabels(texts) {
  return products.filter((p) =>
    texts.some((t) => normalizeLabel(t).includes(normalizeLabel(p.label))),
  );
}
let library;
function loadOCR() {
  if (!library)
    library = new Promise((resolve, reject) => {
      const script = document.createElement("script");
      script.src = "assets/ocr/tesseract.min.js";
      script.onload = resolve;
      script.onerror = () => {
        library = null;
        reject(Error());
      };
      document.head.append(script);
    });
  return library;
}
async function readPhoto(file) {
  if (location.protocol === "file:") {
    modal(
      "撮影の準備",
      "<p>文字認識にはHTTPまたはHTTPSでの起動が必要です。見本はそのまま試せます。</p>" +
        btn("demo", "見本で試す", "wide"),
    );
    return;
  }
  modal(
    "ラベルを読み取り中",
    "<progress></progress><p>端末内で日本語を認識しています。初回は少し時間がかかります。</p>" +
      btn("close", "中止", "wide"),
  );
  const src = URL.createObjectURL(file),
    image = new Image(),
    base = new URL("assets/ocr/", document.baseURI).href;
  let worker,
    stopped = false;
  const stop = () => {
    stopped = true;
    clearTimeout(timeout);
    worker?.terminate();
  };
  sheet.addEventListener("close", stop, { once: true });
  const timeout = setTimeout(() => {
    stop();
    fail("時間内に読み取れませんでした。");
  }, 35000);
  function fail(reason) {
    modal(
      "銘柄を確認できません",
      `<p>${reason} 明るい場所で銘柄名だけが大きく写るように撮り直してください。</p>${btn("retry", "撮り直す", "primary wide")}${btn("close", "閉じる", "wide")}`,
    );
  }
  try {
    image.src = src;
    await Promise.all([image.decode(), loadOCR()]);
    if (stopped) return;
    const canvas = resize(image, 1400);
    worker = await Tesseract.createWorker(["jpn", "jpn_vert"], 1, {
      workerPath: base + "worker.min.js",
      corePath: base + "tesseract-core-lstm.wasm.js",
      langPath: base,
      workerBlobURL: false,
    });
    if (stopped) return;
    const texts = [];
    for (const mode of ["6", "5"]) {
      await worker.setParameters({ tessedit_pageseg_mode: mode });
      const { data } = await worker.recognize(canvas);
      texts.push(data.text);
      if (stopped) return;
    }
    const hits = matchLabels(texts);
    if (hits.length !== 1)
      return fail(
        hits.length ? "複数の候補があります。" : "一致する銘柄がありません。",
      );
    if (blocked(hits[0].id)) {
      modal(
        "登録済みです",
        "<p>候補にあるか、10分以内に登録した銘柄です。</p>" +
          btn("close", "閉じる", "wide"),
      );
      return;
    }
    check(hits[0].id, resize(image, 380).toDataURL("image/jpeg", 0.78));
  } catch {
    if (!stopped) fail("画像または認識データを読み込めませんでした。");
  } finally {
    URL.revokeObjectURL(src);
    clearTimeout(timeout);
    sheet.removeEventListener("close", stop);
    worker?.terminate();
  }
}
actions.retry = () => {
  sheet.close();
  $("#camera").click();
};
for (const input of [$("#camera"), $("#album")])
  input.onchange = () => {
    const file = input.files[0];
    input.value = "";
    if (file) readPhoto(file);
  };
