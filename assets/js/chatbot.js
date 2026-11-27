(() => {
'use strict';
const app=window.FoodShare, panel=document.getElementById('foodshare-chat');
if(!app||!panel)return;
const faq=app.readJSON('faq-data',[]), launcher=document.getElementById('chat-launcher'), messages=document.getElementById('chat-messages'), suggestions=document.getElementById('chat-suggestions'), input=document.getElementById('chat-input');
let opener=launcher, greeted=false;
const normalize=(s)=>String(s).normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f\u0670]/g,'').replace(/[أإآ]/g,'ا').replace(/ى/g,'ي').toLowerCase().replace(/[^\p{L}\p{N}\s]/gu,' ').replace(/\s+/g,' ').trim();
app.matchFAQ=(question)=>{
 const normalized=normalize(question); if(!normalized)return null;
 let best=null, highest=0;
 for(const item of faq){
  const variants=Object.values(app.readJSON('i18n-data',{}).dictionary?.[item.question]||{fr:item.question});
  if(variants.some(q=>normalize(q)===normalized))return item;
  let score=0;
  for(const key of item.keywords){const needle=normalize(key);if(needle&&normalized.includes(needle))score+=needle.length;}
  if(score>highest){highest=score;best=item;}
 }
 return highest>=3?best:null;
};
function bubble(text, own=false, url=null){
 const element=document.createElement('div');element.className='chat-bubble'+(own?' is-user':'');element.textContent=text;
 if(url){const link=document.createElement('a');link.href=app.url(url);link.textContent=app.t('Ouvrir la page')+' →';element.append(document.createElement('br'),link);}
 messages.append(element);while(messages.children.length>40)messages.firstElementChild.remove();messages.scrollTop=messages.scrollHeight;
}
function suggest(exclude=''){
 suggestions.replaceChildren();
 faq.filter(x=>x.id!==exclude).slice(0,4).forEach(item=>{
  const button=document.createElement('button');button.type='button';button.textContent=app.t(item.question);button.addEventListener('click',()=>ask(app.t(item.question)));suggestions.append(button);
 });
}
function ask(question){
 bubble(question,true);const item=app.matchFAQ(question);
 bubble(item?app.t(item.answer):app.t('Je n’ai pas reconnu cette question. Essayez une question suggérée ou consultez la FAQ.'),false,item?.url??'comment-ca-marche.php#faq');suggest(item?.id);
}
function open(trigger=launcher){
 opener=trigger;panel.hidden=false;launcher.setAttribute('aria-expanded','true');
 if(!greeted){bubble(app.t('Bonjour 👋 ! Bienvenue sur FoodShare. Je suis votre assistant et je peux vous aider à comprendre le fonctionnement de notre plateforme. Comment puis-je vous aider ?'));suggest();greeted=true;}
 input.focus();
}
function close(){panel.hidden=true;launcher.setAttribute('aria-expanded','false');opener?.focus();}
launcher.addEventListener('click',()=>panel.hidden?open():close());
document.querySelectorAll('[data-open-chat]').forEach(button=>button.addEventListener('click',()=>open(button)));
document.getElementById('chat-close').addEventListener('click',close);
document.getElementById('chat-form').addEventListener('submit',event=>{event.preventDefault();const text=input.value.trim();if(!text)return;ask(text.slice(0,500));input.value='';input.focus();});
panel.addEventListener('keydown',event=>{if(event.key==='Escape'){event.stopPropagation();close();}});
})();
