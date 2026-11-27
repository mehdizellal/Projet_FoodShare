(() => {
'use strict';
const app=window.FoodShare;
document.querySelector('.language-submit')?.classList.add('js-hidden');
document.getElementById('language')?.addEventListener('change',event=>event.target.form.requestSubmit());
const themeButton=document.getElementById('theme-toggle');
function syncTheme(){const dark=document.documentElement.dataset.theme==='dark';themeButton?.setAttribute('aria-pressed',String(dark));if(themeButton)themeButton.firstElementChild.textContent=dark?'☀':'☾';}
syncTheme();themeButton?.addEventListener('click',()=>{const next=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=next;try{localStorage.setItem('foodshare:theme',next);}catch(e){}syncTheme();});
window.addEventListener('storage',event=>{if(event.key==='foodshare:theme'){document.documentElement.dataset.theme=event.newValue==='dark'?'dark':'light';syncTheme();}});
document.querySelectorAll('[data-password-toggle]').forEach(button=>button.addEventListener('click',()=>{const input=document.getElementById(button.dataset.passwordToggle);const show=input.type==='password';input.type=show?'text':'password';button.textContent=app.t(show?'Masquer':'Afficher');button.setAttribute('aria-pressed',String(show));}));
const password=document.getElementById('password'), confirmation=document.getElementById('password_confirmation');
const bytes=value=>new TextEncoder().encode(value).length;
function validatePasswords(){
 if(!password||!confirmation)return;
 password.setCustomValidity(password.value&&(bytes(password.value)<10||bytes(password.value)>72)?app.t('Choisissez un mot de passe entre 10 et 72 caractères.'):'');
 confirmation.setCustomValidity(confirmation.value&&confirmation.value!==password.value?app.t('Les deux mots de passe ne correspondent pas.'):'');
 const length=bytes(password.value);const score=Number(length>=10)+Number(length>=14)+Number(/[a-z]/.test(password.value)&&/[A-Z]/.test(password.value))+Number(/[0-9]/.test(password.value)&&/[^\p{L}\p{N}]/u.test(password.value));
 document.getElementById('password-meter').value=score;
 document.getElementById('password-strength').textContent=password.value?app.t(['Très faible','Faible','Moyen','Bon','Fort'][score]):'';
}
password?.addEventListener('input',validatePasswords);confirmation?.addEventListener('input',validatePasswords);
document.querySelectorAll('form.auth-form, form.contact-form').forEach(form=>{form.addEventListener('submit',()=>{if(!form.checkValidity())return;const button=form.querySelector('button[type=submit]');button.disabled=true;button.textContent=app.t('Traitement en cours…');});});
window.addEventListener('pageshow',()=>document.querySelectorAll('.auth-form button[type=submit], .contact-form button[type=submit]').forEach(button=>{button.disabled=button.dataset.initialDisabled==='true';if(button.dataset.label)button.textContent=button.dataset.label;}));
document.querySelectorAll('.auth-form button[type=submit], .contact-form button[type=submit]').forEach(button=>{button.dataset.label=button.textContent;button.dataset.initialDisabled=String(button.disabled);});
const role=document.getElementById('role'),provider=document.getElementById('provider-type-field');const syncRole=()=>{if(provider)provider.hidden=role.value!=='offreur';};role?.addEventListener('change',syncRole);if(role)syncRole();
})();
