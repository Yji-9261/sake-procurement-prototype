const $=id=>document.getElementById(id), esc=s=>String(s??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';')
const icon=d=>`<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${d}"/></svg>`
let timer
const today=()=>new Date().toLocaleDateString('sv-SE'),yen=n=>'¥'+n.toLocaleString('ja-JP')
function note(s){
 let m=$('message');($('modal')?.open?$('modal'):document.body).append(m);m.textContent=s;m.hidden=false;clearTimeout(timer);timer=setTimeout(()=>m.hidden=true,3500)
}
// 試作版のブラウザ保存。Laravelのユーザーごとに台帳を分ける。
const storageKey='sake.blade.v2.'+document.body.dataset.user
const home=document.body.dataset.home
const listKey=storageKey+'.list'
const state=JSON.parse(sessionStorage.getItem(listKey)||'{}')
const stores=['本店','2号店']
let active=state.active??-1
const branches=()=>stores.map(()=>({stock:0}))
const reserveId=2
const locations=[...stores,'ストック']
const stockOf=(p,i=active)=>i<0?p.branches.reduce((n,r)=>n+r.stock,p.reserve):i===reserveId?p.reserve:p.branches[i].stock
function logChange(p,text){
 p.changes.unshift({at:new Date().toLocaleString('ja-JP'),text})
}
function bottle(name){
 const n=name.charCodeAt(0)%5
 const bg=['efe7de','e2ede6','e5eaf3','f4ebd5','eee5eb'][n],glass=['4b3022','184938','213e60','5b4720','352d39'][n]
 return `<span class="art" style="background:#${bg}"><svg width="33" height="58" viewBox="0 0 36 64"><path fill="#${glass}" d="M13 5h10v12q0 3 4 6t4 10v26q0 3-3 3H8q-3 0-3-3V33q0-7 4-10t4-6Z"/><rect x="12" y="2" width="12" height="6" rx="1" fill="#ba9658"/><path d="M15 9v10l-6 9v29" stroke="#fff" stroke-opacity=".24" stroke-width="2" fill="none"/><path fill="#fffdf2" d="M6 30h24v26H6z"/><circle cx="26" cy="51" r="2" fill="#ad4537"/><text x="17" y="41" font-family="serif" font-weight="bold" text-anchor="middle" font-size="11" fill="#252b2a">${esc(name[0])}<tspan x="17" dy="11">${esc(name[1])}</tspan></text></svg></span>`
}
const labels={region:'生産県名',brew:'蔵名',taste:'フレーバー',memo:'コメント',glass:'定価グラス',go:'定価1合',market:'市場価格グラス',expected:'うちで売れる予想額グラス'}
const prices=['glass','go','market','expected']
// 内部IDは固定。旧データはIDを表示番号の初期値にする。
const numberOf=p=>p.number??p.id
const digits=p=>String(numberOf(p)).padStart(3,'0')
const no=p=>'No.'+digits(p)
const normalize=s=>s.normalize('NFKC').replace(/\s/g,'').toLowerCase()
const find=(b,name,ml)=>b.products.find(p=>normalize(p.name)===normalize(name)&&p.ml===ml)
const latest=p=>p.history[0]||{day:'',price:null}
const get=id=>book.products.find(p=>p.id===Number(id))
const productNumbers=Array.from({length:999},(_,i)=>String(i+1).padStart(3,'0'))
function availableNumber(b,requested){
 const used=new Set(b.products.map(numberOf))
 const next=requested||Number(productNumbers.find(n=>!used.has(Number(n))))
 if(!Number.isInteger(next)||next<1||next>999)throw Error('001〜999に空き番号がありません')
 if(used.has(next))throw Error('選択したNoは登録済みです')
 return next
}
function receive(b,x,id){
 const p=id?b.products.find(p=>p.id===id):find(b,x.name,x.ml)
 const item=p||{number:availableNumber(b,x.number),id:b.next++,name:x.name,ml:x.ml,region:x.region,memo:x.memo,reserve:0,branches:branches(),changes:[],history:[]}
 if(!p)b.products.push(item)
 const store=x.store??reserveId
 if(store===reserveId)item.reserve+=x.qty
 else item.branches[store].stock+=x.qty
 item.history.unshift({store,day:x.day,qty:x.qty,price:x.price,name:x.name,ml:item.ml,total:x.total})
 item.history.sort((a,b)=>b.day.localeCompare(a.day))
 return item
}
// DBの内容が同じ間だけ、試作版のローカル編集を引き継ぐ。
const savedBook=localStorage.getItem(storageKey)
const draft=savedBook && JSON.parse(savedBook)
let book=draft?.version===bookVersion ? draft.book : initialBook
let previousSave=savedBook
function save(change,msg,view=active){
 try{
  const b=JSON.parse(JSON.stringify(book))
  change(b)
  if(localStorage.getItem(storageKey)!==previousSave)throw Error('別画面で更新されました。再読み込みしてください')
  const serialized=JSON.stringify({version:bookVersion,book:b})
  localStorage.setItem(storageKey,serialized)
  previousSave=serialized
  const list=$('inventoryList')
  if(list){
   book=b
   render()
   note(msg)
   return
  }
  const keepFilter=$('editor')?.dataset.id
  sessionStorage.setItem(listKey,JSON.stringify({...state,active:view,query:keepFilter?state.query:'',top:keepFilter?state.top:0,message:msg}))
  location.replace(home)
 }catch(e){note(e.message)}
}
function values(el){
 return Object.fromEntries([...el.querySelectorAll('input[name],textarea[name]')].map(t=>[t.name,t.type==='textarea'?t.value:t.type==='number'&&t.value!==''?Number(t.value):t.value.trim()]))
}
function submit(fn,form){form.onsubmit=e=>{e.preventDefault();fn(e.target)}}
function canDelete(p){
 return p.reserve===0&&p.branches.every(r=>r.stock===0)
}
window.addEventListener('pageshow',event=>{if(event.persisted)location.reload()})
