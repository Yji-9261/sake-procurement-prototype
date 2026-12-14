function priceNotice(p){
 if(!p?.previousPrices)return ''
 return '旧価格に差があったため本店の価格を共通価格にしています。以前の2号店の価格は'+Object.entries(p.previousPrices).map(([k,v])=>labels[k]+' '+yen(v)).join('、')+'です。編集して保存すると共通価格が確定します。'
}
function confirmStock(p,nums){
 const changes=[reserveId,0,1].filter(i=>stockOf(p,i)!==nums[i])
 if(!changes.length)return true
 const before=stockOf(p,-1),after=nums.reduce((a,b)=>a+b,0)
 const lines=changes.map(i=>locations[i]+'　'+stockOf(p,i)+'本 → '+nums[i]+'本')
 const message=before===after?'総在庫は'+before+'本のままです。内訳を変更してよろしいですか？':
  '在庫数が'+before+'本から'+after+'本に変更になりますが、よろしいですか？'
 return confirm([message,'',no(p)+'　'+p.name,...lines].join('\n'))
}
const stockOrder=[reserveId,0,1]
function stockFields(p){
 return `<section class="branch" id="stockFields">
 <div class="flex">${bottle(p.name)}<div><strong>${esc(p.name)}</strong><p class="muted">${p.ml} ml　最新仕入単価 ${latest(p).price==null?"—":yen(latest(p).price)}</p></div></div>
 <h3>在庫変更</h3><div class="stockInputs">${stockOrder.map(i=>`<label><b>${locations[i]}</b><span class="beforeStock">変更前 ${stockOf(p,i)}本</span><input type="number" name="stock${i}" min="0" inputmode="numeric" required value="${stockOf(p,i)}"></label>`).join('')}</div>
 <p id="preview" aria-live="polite"></p></section>`
}
function setupStock(form,p){
 const total=stockOf(p,-1)
 function preview(){
  const nums=locations.map((_,i)=>form.elements['stock'+i].valueAsNumber)
  const next=nums.reduce((a,b)=>a+b,0)
  const valid=nums.every(n=>Number.isSafeInteger(n)&&n>=0)&&Number.isSafeInteger(next)
  const diff=next-total
  const changed=nums.some((n,i)=>n!==stockOf(p,i))
  form.querySelector('.primary').disabled=!valid
  $('removeProduct').disabled=!canDelete(p)||!valid||next!==0
  $('preview').textContent=!valid?'各欄に0以上の整数を入力してください':
   '総在庫 '+total+'本'+(changed?' → '+next+'本　'+(diff?(diff>0?'+':'')+diff+'本':'内訳のみ変更'):'')
 }
 $('stockFields').oninput=preview
 preview()
}
const deleteWarning='ストック・本店・2号店の在庫がすべて0本になると削除できます。'
function erase(id){
 if(!canDelete(get(id)))return note(deleteWarning)
 if(confirm(no(get(id))+' のストック・両店舗の在庫・価格・全履歴と商品を削除していいですか？'))save(b=>b.products=b.products.filter(p=>p.id!==id),'削除しました')
}
function setupNumberSelect(form,current){
 const selector=$('productNumber')
 const products=new Map(book.products.map(p=>[digits(p),p]))
 const free=productNumbers.find(n=>!products.has(n))
 const options=document.createDocumentFragment()
 for(const n of productNumbers){
  const p=products.get(n)
  options.append(new Option(p?n+'　'+p.name+'（'+p.ml+'ml）':n,n))
 }
 if(!current)selector.add(new Option('自動','auto'))
 selector.append(options)
 const nameInput=form.elements.namedItem('name')
 function updateTitle(){
  const n=selector.value==='auto'?free:selector.value
  const title='No.'+(n||'---')+' '+(nameInput.value.trim()||'新規登録')
  $('editorTitle').textContent=title
  $('editorTitle').title=title
  document.title=title+' ｜ 酒帳'
 }
 nameInput.addEventListener('input',updateTitle)
 if(current){
  selector.value=digits(current)
  selector.onchange=()=>{
   updateTitle()
   const n=selector.value
   const other=products.get(n)
   selector.setCustomValidity(n?'':'空き番号がありません。')
   $('numberInfo').textContent=!n?'空き番号がありません。':
    other===current?'使用中のNoを選ぶと、保存時に番号を交換します。':
    other?other.name+'（'+other.ml+'ml）と番号を交換します。'+no(current)+' ⇄ '+no(other):
    no(current)+' → No.'+n+' に変更します。'
  }
  selector.onchange()
  return
 }
 function fill(){
  const value=selector.value,p=products.get(value),blank=value!=='auto'&&!p
  const set=(key,v)=>{form.elements.namedItem(key).value=v??''}
  for(const key of ['name','ml','region','brew','taste','memo'])set(key,p?.[key])
  for(const k of prices)set(k,p?.[k])
  $('priceNotice').textContent=priceNotice(p)
  for(const key of ['name','ml'])form.elements.namedItem(key).readOnly=!!p
  set('day',blank?'':today())
  set('qty',blank?'':1)
  set('price',p?latest(p).price:'')
  updateTitle()
  $('numberInfo').textContent=p?'登録済みの商品です。今回の入荷本数と仕入単価を確認してください。':
   blank?'未登録のNoです。新しい商品情報を入力してください。':
   free?'新しい商品には No.'+free+' を割り当てます。':'空き番号がありません。登録済みのNoを選択してください。'
  form.querySelector('.primary').textContent=p?'入荷を追加':'保存する'
 }
 selector.onchange=fill
 fill()
}
function renderEditor(id){
 const p=get(id)||{}
 const form=$('productForm')
 if(id){
  if(!p.id){location.replace(home);return}
  $('stockPanel').innerHTML=stockFields(p)
  $('removeProduct').onclick=()=>erase(id)
  $('deleteWarning').textContent=canDelete(p)?'':deleteWarning
  $('priceNotice').textContent=priceNotice(p)
  for(const k of ['name','ml','region','brew','taste','memo',...prices])form.elements.namedItem(k).value=p[k]??''
  setupStock(form,p)
 }
 setupNumberSelect(form,id?p:null)
 submit(form=>{
  const x=values(form),same=find(book,x.name,x.ml)
  const chosen=$('productNumber').value
  const target=book.products.find(y=>digits(y)===chosen)
  const registered=id?null:target
  if(id){
   if(same&&same.id!==id)return note('同じ銘柄・容量が '+no(same)+' にあります')
   if(target&&target.id!==id){
    const line=(product,other)=>product.name+'（'+product.ml+'ml） '+no(product)+' → '+no(other)
    if(!confirm('次の2商品のNoを入れ替えますか？\n\n'+line(p,target)+'\n'+line(target,p)))return
   }
  }else if(registered){
   if(registered.name!==x.name||registered.ml!==x.ml)return note('銘柄・容量の変更は一覧の商品を選んで行ってください')
   const changed=['region','brew','taste','memo'].some(k=>(registered[k]??'')!==x[k])||
    prices.some(k=>(registered[k]??'')!==x[k])
   if(changed&&!confirm('入荷と同時に登録済みの商品情報・価格を更新しますか？'))return
  }else if(chosen!=='auto'){
   if(same)return note('同じ銘柄・容量は '+no(same)+' を選択してください')
   x.number=Number(chosen)
  }
  if(same&&!id&&!registered){
   if(!confirm(no(same)+' に入荷を追加します。既存の商品情報を維持してよろしいですか？'))return
  }
  const nums=locations.map((_,i)=>x['stock'+i])
  if(id&&!confirmStock(p,nums))return
  save(b=>{
   const item=id?b.products.find(y=>y.id===id):receive(b,x,registered?.id)
   if(same&&!id&&!registered)return
   if(id&&target?.id!==id){
    if(target){
     const other=b.products.find(y=>y.id===target.id)
     other.number=numberOf(item)
     item.number=numberOf(target)
    }else{
     item.number=availableNumber(b,Number(chosen))
    }
   }
   for(const k of ['name','ml','region','brew','taste','memo'])item[k]=x[k]
   if(id||prices.some(k=>(item[k]??'')!==x[k]))delete item.previousPrices
   for(const k of prices)item[k]=x[k]
   if(id){
    const changes=stockOrder.filter(i=>stockOf(item,i)!==nums[i])
    if(changes.length)logChange(item,'在庫変更　'+changes.map(i=>locations[i]+' '+stockOf(item,i)+'本 → '+nums[i]+'本').join('、'))
    item.reserve=nums[reserveId]
    item.branches.forEach((r,i)=>r.stock=nums[i])
   }
  },id?'保存しました':'ストックに入荷しました',id?active:reserveId)
 },form)
}

const editorId=$('editor').dataset.id
renderEditor(editorId?Number(editorId):undefined)
