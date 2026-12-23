const moods = ["華やぎ", "余韻", "発見", "軽やか", "食卓"];
const matchTags = [
  [0, 1],
  [4, 5],
  [6, 0],
  [3, 2],
  [5, 3],
];
// 各設問の選択肢は5つの気分に順に対応する。
const openings = [
  "今夜の過ごし方は？|ちょっとお祝い|静かに読書|知らない街へ|夜風にあたる|仲間と囲む鍋",
  "休日の朝に向かうなら？|花の市場|古い喫茶店|初めての街|川沿いの道|朝市",
  "今の気持ちに近いのは？|心が弾む|しみじみ|わくわく|のびのび|ほっとする",
  "旅行の楽しみは？|夜景|温泉|路地裏探し|サイクリング|郷土料理",
  "今夜の映画は？|ミュージカル|人間ドラマ|冒険もの|コメディ|家族の物語",
  "いま贈られるなら？|花束|手紙|旅の切符|風鈴|手料理",
  "寄り道をするなら？|テラス席|小さな本屋|新しい店|公園|昔ながらの定食屋",
];
const pathsByMood = [
  [
    "お祝いに添えるなら？",
    "花を飾るならどこ？",
    "どんな光で包みたい？",
    "特別な日に聴きたい音は？",
  ],
  [
    "静かな夜に欲しいものは？",
    "手紙を書くならどこで？",
    "旅の記憶に残る光は？",
    "眠る前に聴くなら？",
  ],
  [
    "旅の荷物に忍ばせるなら？",
    "見知らぬ街でどこに入る？",
    "遠くに見えたのは？",
    "街角から聞こえるものは？",
  ],
  [
    "風に乗せて届けたいものは？",
    "休憩する場所は？",
    "窓から差し込む光は？",
    "散歩中に耳に入る音は？",
  ],
  [
    "食卓に添えるなら？",
    "みんなで集まる場所は？",
    "テーブルを照らすのは？",
    "食事中の音楽は？",
  ],
];
const options = [
  "一輪の花|古い写真|異国のしおり|白いハンカチ|小さな菓子",
  "屋上テラス|木の書斎|秘密の小部屋|湖畔のベンチ|台所",
  "花火|夕焼け|ネオン|木漏れ日|灯りのともる家",
  "ピアノ|チェロ|ジャズ|アコースティックギター|合唱",
];

const intuition = [
  "心に残る色は？|桜色|琥珀色|紫|水色|若草色",
  "一枚の絵を選ぶなら？|満開の花|古い町並み|抽象画|朝の海|田園",
  "窓の外には？|花吹雪|初雪|虹|青空|実りの秋",
  "好きな時間帯は？|宵の口|真夜中|夜明け前|朝|お昼",
  "一瞬で浮かんだのは？|蝶|月|流れ星|小鳥|稲穂",
  "惹かれる器は？|切子|備前焼|個性的な形|薄いガラス|手になじむ陶器",
];
const endings = [
  "最後に、今夜の出会いは？",
  "次の旅先は？",
  "次に聴く曲は？",
  "次に開く本は？",
  "次に歩きたい道は？",
  "今夜の一杯に望むのは？",
];
let answers = [],
  seed = 0;
function ask() {
  const step = answers.length;
  const branch = answers.at(-1) ?? 0;
  const n = (seed + branch + step * 2) % 4;
  const [q, ...choices] =
    step === 0
      ? openings[seed % 7].split("|")
      : step === 4
        ? [endings[seed % 6], "新しい出会い", "なじみの安心感"]
        : step === 3
          ? intuition[(seed + branch) % 6].split("|")
          : [pathsByMood[branch][n], ...options[n].split("|")];
  modal(
    "今日の気分で選ぶ",
    `<small>${step + 1} / 5</small><progress max="5" value="${step + 1}"></progress><h3>${q}</h3>${choices.map((v, i) => btn("answer:" + i, v, "wide")).join("")}${btn("answer:auto", "おまかせ", "wide link")}${step ? btn("previous", "前の質問へ", "wide") : ""}`,
  );
}
function traits() {
  const list = owned();
  return axes.map((name) => {
    const items = list.filter((p) => p.tags.includes(name)),
      rated = items.map(stars).filter(Boolean);
    const sum = rated.reduce((a, b) => a + b, 0);
    return {
      name,
      count: rated.length,
      score: (3 * (sum - rated.length * 3)) / (rated.length + 1),
      like: rated.length ? Math.round((sum / rated.length - 1) * 25) : null,
      ratio: Math.round((100 * items.length) / (list.length || 1)),
    };
  });
}
function suggestions(quiz) {
  const stats = traits(),
    rated = owned().some(stars);
  function rank(p) {
    const own = drank(p) && stars(p) ? stars(p) - 3 : 0;
    const tags = stats.filter((t) => p.tags.includes(t.name));
    const affinity =
      tags.reduce((s, t) => s + (rated ? t.score : t.ratio / 20), 0) /
      tags.length;
    let score = rated ? affinity + own : affinity;
    const reasons = [];
    if (quiz) {
      score = rated ? Math.max(-6, Math.min(6, score)) : 0;
      answers.slice(0, 4).forEach((a, i) => {
        if (matchTags[a].some((k) => p.tags.includes(axes[k]))) {
          score += [4, 3, 3, 3][i] * 10;
          reasons.push(moods[a]);
        }
      });
      if (answers[4] === Number(drank(p))) score += 9;
    }
    const best = tags.sort((a, b) =>
      rated ? b.score - a.score : b.ratio - a.ratio,
    )[0];
    const reason = reasons.length
      ? unique(reasons).join("・") + "の気分に"
      : rated && best.score > 0
        ? best.name + "の評価から"
        : !rated && best.ratio
          ? best.name + "の記録から"
          : p.taste + "の一本";
    return { p, score, reason };
  }
  returnView = () => suggestions(quiz);
  modal(
    quiz ? "今日の気分に合う日本酒" : "あなたに合う日本酒",
    `<p>${quiz ? "あなたの回答から、各店のおすすめを選びました。" : rated ? "飲んだ銘柄の星評価を参考にしました。" : owned().length ? "星評価がないため、飲んだ銘柄を参考にしました。" : "記録がないため、販売中のメニューから紹介します。"}</p>${shops
      .map((s, i) => {
        const ranked = products
          .filter((p) => p.offers[i])
          .map(rank)
          .sort((a, b) => b.score - a.score)
          .slice(0, quiz ? 2 : 3);
        return `<section><h3>${esc(s)}</h3>${ranked.map(({ p, reason }, j) => `<div class="${j ? "" : "best"}">${row(p, reason + "<br>" + price(p.offers[i]))}</div>`).join("") || "販売中の銘柄はありません"}${btn("shop:" + encodeURIComponent(s), esc(s) + "のメニュー", "wide primary")}</section>`;
      })
      .join("")}${quiz ? btn("previous", "前の質問へ", "wide") : ""}`,
  );
}
Object.assign(actions, {
  quiz: () => {
    answers = [];
    seed = Math.floor(Date.parse(day()) / 86400000);
    ask();
  },
  answer: (v) => {
    answers.push(
      v === "auto"
        ? answers.length === 4
          ? null
          : (seed + answers.length * 3) % 5
        : +v,
    );
    answers.length === 5 ? suggestions(true) : ask();
  },
  previous: () => {
    answers.pop();
    ask();
  },
  recommend: () => suggestions(false),
});
