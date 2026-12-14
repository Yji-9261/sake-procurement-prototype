$('scan').insertAdjacentHTML('afterbegin',icon('M5 2h14v20l-3-2-4 2-4-2-3 2zM9 8h6M9 13h6'))
$('add').insertAdjacentHTML('afterbegin',icon('M12 4v16M4 12h16'))
$('query').before(...new DOMParser().parseFromString(icon('M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0M15 15l6 6'),'text/html').body.children)
// 都道府県コード 01〜47。県・府・都を省いた入力も同じ順位にする。
const prefectureCodes=new Map()
const prefectures=[
 '北海道','青森県','岩手県','宮城県','秋田県','山形県','福島県',
 '茨城県','栃木県','群馬県','埼玉県','千葉県','東京都','神奈川県',
 '新潟県','富山県','石川県','福井県','山梨県','長野県','岐阜県','静岡県','愛知県',
 '三重県','滋賀県','京都府','大阪府','兵庫県','奈良県','和歌山県',
 '鳥取県','島根県','岡山県','広島県','山口県','徳島県','香川県','愛媛県','高知県',
 '福岡県','佐賀県','長崎県','熊本県','大分県','宮崎県','鹿児島県','沖縄県'
]
prefectures.forEach((name,i)=>{
 prefectureCodes.set(name,i+1)
 prefectureCodes.set(name.replace(/[都府県]$/,''),i+1)
})
function compareOrigin(a,b,direction){
 const code=p=>prefectureCodes.get(normalize(p.region||''))
 const x=code(a),y=code(b)
 if(!x||!y)return Number(!x)-Number(!y)
 return direction*(x-y)||(a.brew||'').localeCompare(b.brew||'','ja')
}
const columns=[
 ['No','No',(a,b)=>numberOf(a)-numberOf(b)],
 ['商品','商品',(a,b)=>a.name.localeCompare(b.name,'ja',{numeric:true})],
 ['生産元','生産元',compareOrigin],
 ['在庫本数','在庫',(a,b)=>stockOf(a)-stockOf(b)],
 ['最終仕入日','仕入日',(a,b)=>latest(a).day.localeCompare(latest(b).day)],
 ['最新仕入単価','単価',(a,b)=>latest(a).price-latest(b).price]
]
const directions=['昇順','降順']
let column=state.column??0,desc=state.desc??false
columns.forEach(([label,short],i)=>{
 const button=document.createElement('button')
 button.type='button'
 if(columns[i][2]===compareOrigin)button.classList.add('origin-sort')
 if(columns[i][2]===compareOrigin)button.title='都道府県コード順（北海道 ⇄ 沖縄県）'
 button.innerHTML='<span class="desktop">'+label+'</span><span class="mobile">'+short+'</span><span aria-hidden="true"></span>'
 button.onclick=()=>{
  desc=column===i?!desc:false
  column=i
  render()
 }
 $('columns').append(button)
})
for(const i of [-1,reserveId,0,1])$('stores').add(new Option('',String(i)))
$('stores').onchange=()=>{
 active=Number($('stores').value)
 render()
}
function render(){
 for(const option of $('stores').options){
  const i=Number(option.value)
  const total=book.products.reduce((n,p)=>n+stockOf(p,i),0)
  option.textContent=(locations[i]??'総在庫')+'（'+total.toLocaleString('ja-JP')+'本）'
 }
 $('stores').value=String(active)
 const q=normalize($('query').value)
 const rows=book.products.filter(p=>normalize(p.name).includes(q))
 const compare=columns[column][2],direction=desc?-1:1
 rows.sort((a,b)=>(compare===compareOrigin?compare(a,b,direction):direction*compare(a,b))||numberOf(a)-numberOf(b))
 Array.from($('columns').children).forEach((button,i)=>{
  const current=i===column
  button.toggleAttribute('data-current',current)
  button.lastElementChild.textContent=current?(desc?' ↓':' ↑'):' ↕'
  button.setAttribute('aria-label',columns[i][0]+(current?'、現在'+directions[Number(desc)]:'')+'、'+directions[current&&!desc?1:0]+'に並べ替え')
 })
 $('count').textContent=rows.length+' 商品'
 $('products').innerHTML=rows.length?rows.map(p=>{
 const x=latest(p),stock=`<b class="stock ${stockOf(p)?'':'zero'}">${stockOf(p)} 本</b>`
 return `<button class="row" onclick="edit(${p.id})"><span class="product-no">${digits(p)}</span><span class="flex">${bottle(p.name)}<span><strong class="productName">${esc(p.name)}</strong><small>${p.ml} ml</small></span></span><span class="origin"><span>${esc(p.region||'—')}</span><small>${esc(p.brew||'—')}</small></span><span class="qtyCell">${stock}</span><span class="dateCell"><span class="desktop">${x.day||"—"}</span><span class="mobile"><small>${x.day.slice(0,4)||"—"}</small>${x.day.slice(5).replace('-','/')}</span></span><span class="right">${x.price==null?"—":yen(x.price)}</span><span class="arrow">›</span></button>`
 }).join(''):'<p class="empty">該当する商品はありません</p>'
}
$('report').onclick=()=>{
 show('仕入れ履歴',`<section id="history">
 <div class="range"><label>開始日<input id="since" type="date"></label><label>終了日<input id="until" type="date"></label></div>
 <div class="flex"><button id="thisMonth">今月</button><button id="lastMonth">先月</button><button id="anyDate">全期間</button></div>
 <div id="summary" aria-live="polite"></div>
 <p class="muted">全商品の仕入日で集計します。割り振り・店舗間移動・在庫修正は含みません。</p>
 <table><thead><tr><th>仕入日</th><th>銘柄・容量</th><th>本数</th><th>仕入金額</th></tr></thead><tbody id="records"></tbody></table>
 </section>`)
 const start=$('since'),end=$('until')
 const history=book.products.flatMap(p=>p.history.map(h=>({
  day:h.day,id:no(p),name:h.name||p.name,ml:h.ml??p.ml,qty:h.qty,price:h.price,total:h.total??h.price*h.qty
 }))).sort((a,b)=>b.day.localeCompare(a.day))
 function update(){
  const invalid=start.value&&end.value&&start.value>end.value
  const rows=invalid?[]:history.filter(x=>(!start.value||x.day>=start.value)&&(!end.value||x.day<=end.value))
  const sum=k=>rows.reduce((n,x)=>n+x[k],0)
  $('summary').innerHTML=`<div>仕入金額 合計<strong>${yen(sum('total'))}</strong>${new Set(rows.map(x=>x.id)).size}商品 ・ ${sum('qty')}本</div><button class="primary" id="csv" ${rows.length?'':'disabled'}>CSV出力</button>`
  $('records').innerHTML=rows.map(x=>`<tr><td>${esc(x.day)}</td><td>${esc(x.name)}<small>${x.id} ・ ${x.ml}ml</small></td><td>${x.qty}本</td><td>${yen(x.total)}<small>${yen(x.price)} / 本</small></td></tr>`).join('')||
   `<tr><td colspan="4">${invalid?'終了日は開始日以降にしてください。':'該当する仕入れはありません。'}</td></tr>`
  $('csv').onclick=()=>downloadHistory(rows,start.value,end.value)
 }
 function month(offset){
  const [y,m]=today().split('-').map(Number)
  start.value=new Date(y,m-1+offset,1).toLocaleDateString('sv-SE')
  end.value=new Date(y,m+offset,0).toLocaleDateString('sv-SE')
  update()
 }
 start.oninput=end.oninput=update
 $('thisMonth').onclick=()=>month(0)
 $('lastMonth').onclick=()=>month(-1)
 $('anyDate').onclick=()=>{start.value=end.value='';update()}
 update()
}
function downloadHistory(rows,start,end){
 const header=['仕入日','商品No','銘柄','容量（ml）','本数','仕入単価（円）','仕入金額（円）']
 const lines=[header,...rows.map(x=>[x.day,x.id,x.name,x.ml,x.qty,x.price,x.total])]
 function quote(value){
  let text=String(value)
  if(/^\s*[=+@\-＝＋＠－]|^[\t\r\n]/.test(text))text="'"+text
  return '"'+text.replaceAll('"','""')+'"'
 }
 const csv=lines.map(line=>line.map(quote).join(',')).join('\r\n')
 const link=document.createElement('a')
 link.href=URL.createObjectURL(new Blob(['\uFEFF',csv],{type:'text/csv;charset=utf-8'}))
 link.download='仕入れ履歴_'+(start||'最初')+'_'+(end||'最新')+'.csv'
 document.body.append(link)
 link.click()
 link.remove()
 setTimeout(()=>URL.revokeObjectURL(link.href),30000)
}
function show(title,html){
 $('title').textContent=title;$('content').innerHTML=html;$('modal').showModal();$('modal').scrollTop=0
}
$('close').onclick=()=>$('modal').close()
$('query').oninput=render

function navigate(url){
 sessionStorage.setItem(listKey,JSON.stringify({active,column,desc,query:$('query').value,top:window.scrollY}))
 location.assign(url)
}
function edit(id){
 navigate($('inventoryList').dataset.edit.replace('/0/edit','/'+id+'/edit'))
}
for(const key of ['scan','add'])$(key).onclick=()=>navigate($(key).dataset.url)
$('query').value=state.query||''
render()
if(state.message)note(state.message)
window.scrollTo(0,state.top||0)
sessionStorage.removeItem(listKey)
