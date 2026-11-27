/* Shared translations are loaded before every interactive component. */
(() => {
'use strict';
const data=JSON.parse(document.getElementById('i18n-data').textContent);
const app=window.FoodShare=window.FoodShare||{};
app.locale=data.locale;
app.t=(text)=>data.dictionary[text]?.[data.locale]??text;
app.url=(path='')=>data.base+String(path).replace(/^\//,'');
app.category=(offer)=>app.t(offer.category);
})();
