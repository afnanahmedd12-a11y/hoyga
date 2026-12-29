const $=s=>document.querySelector(s), $$=s=>document.querySelectorAll(s);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>`&#${c.charCodeAt(0)};`);
const names={'':'All Listings',House:'Houses',Land:'Blank Land',Business:'Business Places'};
let all=[],cat='',user=null,joining=false;
const usd=n=>'$'+Number(n).toLocaleString();

function drawing(l){
  let d;
  if(l.cat==='House') d='<path d="M60 50h280v200H60zM190 50v200M60 150h130M190 130h150"/><text x="95" y="105">Bedroom</text><text x="95" y="205">Kitchen</text><text x="225" y="200">Living room</text>';
  else if(l.cat==='Land') d=`<path d="M70 60h260v160H70z" stroke-dasharray="${l.wall==='Fenced wall'?'0':'10'}"/><path d="M20 250h360M355 80V40m-8 12l8-12 8 12"/><text x="150" y="145">${esc(l.dims)}</text><text x="170" y="272">Road</text><text x="349" y="100">N</text>`;
  else d='<path d="M40 250V90l160-50 160 50v160M20 250h360M80 250V140h100v110M220 250V140h100v110M80 165h100M80 190h100M220 165h100M220 190h100"/>';
  return `<svg viewBox="0 0 400 300" fill="none" stroke="#065F46" stroke-width="3" role="img" aria-label="Illustrative diagram, not to scale">${d}</svg>`;
}
const art=l=>`<span class="art">${drawing(l)}${l.image?`<img src="${esc(l.image)}" alt="${esc(l.title)}" onerror="this.remove()">`:''}</span>`;
const specs=l=>l.cat==='House'?[`${l.beds} bedrooms`,`${l.baths} bathrooms`,`${l.size} sqm`,l.furnished]
  :l.cat==='Land'?[`${l.size} sqm`,l.dims,l.wall,l.road]
  :[l.type,`${l.floor} floor`,`${l.traffic} foot traffic`,`${l.size} sqm`];
const meta=l=>esc(`${l.cat} · Available · ${l.hood}`);

function render(){
  const q=$('#q').value.toLowerCase(),h=$('#hood').value,m=+$('#max').value,s=$('#sort').value;
  const list=all.filter(l=>(!cat||l.cat===cat)&&(!h||l.hood===h)&&(!m||l.price<=m)&&`${l.title} ${l.note} ${l.desc} ${l.hood}`.toLowerCase().includes(q))
    .sort((a,b)=>s==='low'?a.price-b.price:s==='high'?b.price-a.price:b.created-a.created);
  $('#count').textContent=`Showing ${list.length} of ${all.length} properties`;
  $('#tabs').innerHTML=Object.entries(names).map(([k,v])=>`<button data-cat="${k}" class="${k===cat?'on':''}" aria-pressed="${k===cat}">${v} (${all.filter(l=>!k||l.cat===k).length})</button>`).join('');
  $('#grid').innerHTML=list.map(l=>`<button class="card" data-id="${esc(l.id)}">${art(l)}<span class="meta">${meta(l)}</span><span><b>${esc(l.title)}</b></span><span>${esc(l.note)}</span><span class="price">${usd(l.price)}/mo</span><span class="meta">${esc(specs(l).join(' · '))}</span></button>`).join('');
  $('#empty').hidden=list.length>0;
  $('#reset').hidden=!(cat||q||h||m);
  $$('nav a').forEach(a=>a.classList.toggle('on',a.dataset.cat===cat));
}
function reset(){cat='';$('#q').value=$('#hood').value=$('#max').value='';render()}
function toast(t){const e=$('#toast');e.innerHTML=`${esc(t)} <button>Dismiss</button>`;e.hidden=false}

function detail(l){
  const d=$('#detail'),digits=l.phone.replace(/\D/g,'');
  const msg=`Hello ${l.owner}, I am interested in the ${l.cat}: ${l.title} in ${l.hood}, ${usd(l.price)} per month.`;
  const features=l.cat==='House'?['Private home',l.furnished]:l.cat==='Land'?[l.wall,l.road]:[l.type,l.traffic+' foot traffic'];
  d.innerHTML=`<button class="close" aria-label="Close">✕</button><div class="two"><div>${art(l)}</div><div><p class="meta">${meta(l)}</p><h2>${esc(l.title)}</h2><p class="price">${usd(l.price)}/mo</p><div class="specs">${specs(l).map(x=>`<b>${esc(x)}</b>`).join('')}</div><p>${esc(l.desc)}</p><ul>${features.map(x=>`<li>${esc(x)}</li>`).join('')}</ul><p>${esc(l.owner)}<br>${esc(l.phone)}</p><a class="btn" target="_blank" rel="noopener" href="https://wa.me/${digits}?text=${encodeURIComponent(msg)}">WhatsApp Owner</a> <a class="btn amber" href="tel:+${digits}">Call Owner</a>${l.mine?`<p><button data-remove="${esc(l.id)}">Remove my listing</button></p>`:''}</div></div>`;
  d.showModal();
}
async function api(body){
  const r=await fetch('api.php',body&&{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const j=await r.json(); if(!r.ok) throw Error(j.error); return j;
}
const go=()=>$('#listings').scrollIntoView();
const fields=()=>$$('fieldset').forEach(f=>f.hidden=f.disabled=f.dataset.for!==$('#add').cat.value);

document.addEventListener('click',async e=>{
  if(e.target.tagName==='DIALOG') return e.target.close();
  const t=e.target.closest('button,a'); if(!t)return;
  if(t.id==='menu'){t.setAttribute('aria-expanded',$('nav').classList.toggle('open'));return}
  if(t.closest('nav'))$('nav').classList.remove('open');
  if(t.dataset.cat!==undefined){cat=t.dataset.cat;render()}
  if(t.dataset.hood){$('#hood').value=t.dataset.hood;render()}
  if(t.dataset.id)detail(all.find(l=>l.id===t.dataset.id));
  if(t.id==='switch'){joining=!joining;mode()}
  if(t.id==='account'){
    if(user){await api({action:'logout'});location.reload()}else $('#auth').showModal();
    return;
  }
  if(t.classList.contains('add')){
    if(!user){$('#auth').showModal();return}$('#error').textContent='';fields();$('#form').showModal()}
  if(t.classList.contains('close'))t.closest('dialog').close();
  if(t.id==='reset'||t.id==='all')reset();
  if(t.closest('#toast'))$('#toast').hidden=true;
  if(t.dataset.remove){
    if(!t.dataset.sure){t.dataset.sure=1;t.textContent='Click again to remove';return}
    const id=t.dataset.remove;
    try{await api({action:'delete',id});all=all.filter(l=>l.id!==id);$('#detail').close();render();toast('Listing removed.')}
    catch(x){t.textContent=x.message}
  }
});
$('#search').onsubmit=e=>{e.preventDefault();const f=e.target;cat=f.cat.value;$('#hood').value=f.hood.value;$('#max').value=f.max.value;$('#q').value='';render();go()};
['q','hood','max','sort'].forEach(id=>$('#'+id).addEventListener('input',render));
$('#add').cat.onchange=fields;
$('#add').onsubmit=async e=>{
  e.preventDefault();const f=e.target,b=f.querySelector('.btn');b.disabled=true;
  try{
    const j=await api(Object.fromEntries(new FormData(f)));
    f.reset();$('#form').close();$('#sort').value='new';reset();go();toast('Submitted. It will appear once your payment is confirmed.');
  }catch(x){$('#error').textContent=x.message}
  b.disabled=false;
};
api().then(j=>{all=j;render()}).catch(()=>$('#count').textContent='Could not load listings. Run this site through a PHP server.');
function mode(){$('#namerow').hidden=!joining;$('#authtitle').textContent=joining?'Create an account':'Sign in';$('#switch').textContent=joining?'I already have an account':'Create an account';$('#autherror').textContent=''}
function signed(u){user=u;$('#account').textContent=u?'Sign out':'Sign in';$('#adminlink').hidden=u?.role!=='admin'}
$('#login').onsubmit=async e=>{
  e.preventDefault();
  try{
    const j=await api({...Object.fromEntries(new FormData(e.target)),action:joining?'register':'login'});
    signed(j.user);e.target.reset();$('#auth').close();all=await api();render();toast(`Signed in as ${j.user.name}.`);
  }catch(x){$('#autherror').textContent=x.message}
};
fetch('api.php?me=1').then(r=>r.json()).then(j=>signed(j.user)).catch(()=>{});
