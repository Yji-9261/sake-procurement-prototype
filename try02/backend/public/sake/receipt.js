const byNumber=()=>[...book.products].sort((a,b)=>numberOf(a)-numberOf(b))
function scan(){
 $('linesForm').elements.namedItem('day').value=today()
 const video=$('live'),photo=$('photo'),status=$('cameraStatus'),form=$('linesForm')
 const shoot=$('shoot'),retry=$('retry')
 let stream,url,session=0
 function stop(){
  session++
  stream?.getTracks().forEach(track=>track.stop())
  stream=null
  video.srcObject=null
  video.hidden=true
 }
 function cleanup(){
  stop()
  if(url)URL.revokeObjectURL(url)
  photo.removeAttribute('src')
  window.removeEventListener('pagehide',cleanup)
 }
 window.addEventListener('pagehide',cleanup,{once:true})
 function entry(){
  stop()
  form.hidden=false
  shoot.hidden=$('manual').hidden=true
  retry.hidden=false
  retry.textContent=url?'撮り直す':'カメラを起動'
  photo.hidden=!url
  status.textContent=url?'写真は端末内でのみ表示し、保存しません。':''
 }
 function preview(blob){
  if(!blob||!video.isConnected)return
  if(url)URL.revokeObjectURL(url)
  url=URL.createObjectURL(blob)
  photo.onerror=()=>{photo.hidden=true;status.textContent='画像を表示できません。撮り直すか別の画像を選択してください。'}
  photo.src=url
  entry()
 }
 for(const key of ['pick','native']){
  const input=$(key)
  input.onchange=()=>{preview(input.files[0]);input.value=''}
 }
 $('choose').onclick=()=>$('pick').click()
 $('manual').onclick=entry
 function fallback(){
  entry()
  status.textContent='カメラを起動できません。カメラの許可を確認するか、画像を選択してください。'
  retry.textContent='撮影を試す'
  retry.onclick=()=>$('native').click()
 }
 async function start(){
  stop()
  const current=session
  status.textContent='カメラの使用を許可し、レシート全体を画面に収めてください。'
  photo.hidden=retry.hidden=form.hidden=true
  shoot.hidden=$('manual').hidden=false
  shoot.disabled=true
  if(!navigator.mediaDevices?.getUserMedia){
   fallback()
   $('native').click()
   return
  }
  try{
   const source=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'},width:{ideal:1920},height:{ideal:1080}},audio:false})
   if(current!==session||!video.isConnected){source.getTracks().forEach(track=>track.stop());return}
   stream=source
   video.hidden=false
   video.srcObject=stream
   await video.play()
   if(current!==session)return
   status.textContent='レシート全体が映ったら「撮影」を押してください。'
   shoot.disabled=false
  }catch{if(current===session)fallback()}
 }
 retry.onclick=start
 shoot.onclick=()=>{
  if(!video.videoWidth)return
  const current=session
  const canvas=document.createElement('canvas')
  canvas.width=video.videoWidth
  canvas.height=video.videoHeight
  canvas.getContext('2d').drawImage(video,0,0)
  canvas.toBlob(blob=>{
   if(current!==session)return
   if(blob)preview(blob)
   else fallback()
  },'image/jpeg',0.94)
 }
 function readLine(el){
  const x=values(el)
  for(const k of ['ml','qty','total'])x[k]=Number(x[k])
  return x
 }
 function totals(){
  const lines=Array.from($('rows').rows,readLine)
  $('bottles').textContent=lines.reduce((n,x)=>n+(x.qty||0),0)
  $('amount').textContent=yen(lines.reduce((n,x)=>n+(x.total||0),0))
 }
 function append(x){
  const el=$('rows').insertRow()
  const total=x.total??''
  el.innerHTML=`<td><div class="picker"><span></span><select aria-label="商品No" required></select></div><button class="danger" type="button">削除</button></td>
  <td><input type="text" name="name" aria-label="名称" value="${esc(x.name)}" required pattern=".*\\S.*"><small></small></td>
  <td><input name="ml" aria-label="容量（ml）" type="text" inputmode="numeric" pattern="0*[1-9][0-9]*" maxlength="8" required value="${esc(x.ml)}"></td>
  <td><input name="qty" aria-label="本数" type="text" inputmode="numeric" pattern="0*[1-9][0-9]*" maxlength="8" required value="${x.qty??1}"></td>
  <td><input name="total" aria-label="合計金額（円）" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="8" required value="${total}"></td>`
  const sel=el.querySelector('select'),ml=el.querySelector('[name=ml]'),name=el.querySelector('[name=name]')
  function status(){
   const target=get(sel.value)
   el.querySelector('.picker span').textContent=(target?digits(target):sel.value==='new'?'新規':'要確認')+'⌄'
   el.querySelector('small').textContent=target?'→ '+target.name:sel.value==='new'?'新規登録':'登録先を確認'
  }
  function match(){
   const v=readLine(el),same=find(book,v.name,v.ml)
   sel.replaceChildren(new Option('要確認',''))
   if(!same)sel.add(new Option('新規','new'))
   for(const y of byNumber()){

    const opt=new Option(digits(y)+'　'+y.name+' '+y.ml+'ml',y.id)
    sel.add(opt)
   }
   sel.value=same?same.id:v.ml&&v.name?'new':''
   status()
  }
  name.oninput=ml.oninput=match
  sel.onchange=()=>{
   const target=get(sel.value)
   if(target){name.value=target.name;ml.value=target.ml;match()}
   status()
  }
  el.querySelector('button').onclick=()=>{if(confirm('この行を削除していいですか？')){el.remove();totals()}}
  match()
  totals()
 }
 $('rows').addEventListener('input',e=>{
  const t=e.target
  if(t.inputMode==='numeric')t.value=t.value.normalize('NFKC').replaceAll(',','')
 },true)
 $('rows').oninput=totals
 append({})
 $('more').onclick=()=>append({})
 start()
 submit(form=>{
  const lines=[...$('rows').rows]
  if(!lines.length)return note('商品を追加してください')
  const common={...values($('receiptInfo'))}
  save(b=>{
   for(const el of lines){
    const x=readLine(el),target=Number(el.querySelector('select').value)
    if(target&&get(target).ml!==x.ml)throw Error('容量を確認してください')
    receive(b,{...common,...x,price:Math.round(x.total/x.qty)},target)
   }
  },lines.length+'件をストックに登録しました',reserveId)
 },form)
}
scan()
