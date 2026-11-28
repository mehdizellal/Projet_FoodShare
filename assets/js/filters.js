/* Catalogue paginé côté MySQL, composants et filtres publics conservés. */
(() => {
 'use strict';
 function initialize(){
  const app=window.FoodShare,grid=document.getElementById('offers-grid'),template=document.getElementById('offer-card-template'),searchForm=document.getElementById('search-form'),filtersForm=document.getElementById('filters-form');
  if(!app||!grid||!template||!searchForm||!filtersForm)return;
  const count=document.getElementById('offer-count'),pagination=document.getElementById('pagination'),sortSelect=document.getElementById('sort-offers'),favoritesOnly=document.getElementById('favorites-only');
  const searchInput=searchForm.querySelector('[name="q"]'),cityInput=searchForm.querySelector('[name="city"]'),sidebarCity=document.getElementById('sidebar-city');
  let page=1,timer,controller,availabilityActive=false,position=null;
  const checked=name=>Array.from(filtersForm.querySelectorAll('input[name="'+name+'"]:checked'),i=>i.value);
  const isFavoritesOnly=()=>favoritesOnly&&(favoritesOnly.matches('input')?favoritesOnly.checked:favoritesOnly.getAttribute('aria-pressed')==='true');
        function createCard(offer, index) {
            const fragment = template.content.cloneNode(true);
            const card = fragment.querySelector('.offer-card');
            if (!card) return fragment;
            card.dataset.id = offer.id;
            card.dataset.offerId = offer.id;
            const image = card.querySelector('.offer-photo img');
            if (image) {
                image.src = app.url(offer.image);
                image.alt = offer.title;
                image.loading = 'lazy';
            }
            const photoLink = card.querySelector('.offer-photo [data-offer-id], a.offer-photo');
            if (photoLink) photoLink.dataset.offerId = offer.id;
            const badge = card.querySelector('.category-badge');
            if (badge) {
                badge.textContent = app.category(offer);
                badge.dataset.category = offer.category_slug;
                badge.className = `category-badge ${offer.category_slug} badge-${offer.category_slug}`;
            }
            const title = card.querySelector('.offer-title button, .offer-title a, button.offer-title, a.offer-title');
            if (title) { title.textContent = offer.title; title.dataset.offerId = offer.id; }
            const time = card.querySelector('.offer-time [data-text], .offer-time span') || card.querySelector('.offer-time');
            if (time) time.textContent = app.pickupLabel(offer);
            const location = card.querySelector('.offer-location [data-text], .offer-location span') || card.querySelector('.offer-location');
            if (location) location.textContent = `${offer.city} (${offer.postal_code})`;
            const favorite = card.querySelector('[data-favorite-id]');
            if (favorite) {
                favorite.dataset.favoriteId = offer.id;
                favorite.setAttribute('aria-label', `${app.t('Ajouter aux favoris')} : ${offer.title}`);
            }
            const lock = card.querySelector('.offer-lock');
            if (lock) {
                lock.dataset.offerId = offer.id;
                const lockTitle = lock.querySelector('.lock-title');
                const lockCopy = lock.querySelector('.lock-copy');
                const canReserve = app.session.user?.role === 'beneficiaire';
                if (lockTitle) lockTitle.textContent = canReserve ? `${app.money(offer.price)} · ${app.t('Réserver cette offre')}` : (index % 2 === 0 ? app.t("Réservé aux bénéficiaires connectés") : app.t("Commande après connexion"));
                if (lockCopy) lockCopy.textContent = canReserve ? `${offer.quantity} ${app.t('disponible(s)')} · ${app.t(Number(offer.price)===0?app.t("Don gratuit"):app.t("Règlement sur place"))}` : (index % 2 === 0 ? app.t("Connectez-vous pour passer commande") : app.t("Connectez-vous pour en bénéficier"));
            }
            const summary=card.querySelector('.offer-summary'); if(summary)summary.textContent=app.money(offer.price)+' · '+offer.quantity+' '+(offer.unit||'');
            const desc=card.querySelector('.offer-extra');if(desc)desc.textContent=offer.description;
            const rating=card.querySelector('[data-offer-rating]');if(rating)rating.textContent=(offer.provider||'')+(offer.verified?' · '+app.t('Commerce vérifié'):'')+(offer.rating!=null?' · '+Number(offer.rating).toFixed(1)+'/5 ('+offer.reviews+')':'')+(offer.is_demo?' · '+app.t('Démonstration'):'');
            return fragment;
        }


  function pageButton(label,number){
   const b=document.createElement('button');b.type='button';b.className='page-button'+(page===number?' is-active':'');b.textContent=label;
   if(page===number)b.setAttribute('aria-current','page');
   b.addEventListener('click',()=>{page=number;render();});return b;
  }
  async function render(){
   controller?.abort();controller=new AbortController();grid.setAttribute('aria-busy','true');
   const params=new URLSearchParams();
   params.set('q',searchInput.value);params.set('location',cityInput.value);params.set('location2',sidebarCity?.value||'');
   params.set('category',filtersForm.querySelector('[name="category"]:checked')?.value||'');params.set('sort',sortSelect?.value||'newest');params.set('page',String(page));
   const donor=new URLSearchParams(location.search).get('donor');if(donor)params.set('donor',donor);
   if(availabilityActive)for(const v of checked('availability[]'))params.append('availability[]',v);
   for(const v of checked('provider[]'))params.append('provider[]',v);
   if(position){params.set('lat',position.latitude);params.set('lng',position.longitude);}
   if(isFavoritesOnly()){params.set('favorites','1');if(!app.session.user)for(const id of app.favorites||[])params.append('ids[]',id);}
   try{
    const response=await fetch(app.url('actions/rechercher_offres.php')+'?'+params,{signal:controller.signal,headers:{Accept:'application/json'}});
    const data=await response.json();if(!response.ok)throw Error(data.error||app.t('Catalogue indisponible.'));
    app.offers=data.offers;page=data.page;grid.replaceChildren();
    data.offers.forEach((o,i)=>grid.append(createCard(o,i)));
    if(!data.offers.length){const p=document.createElement('p');p.className='empty-state';p.textContent=app.t('Aucune offre ne correspond à votre recherche');grid.append(p);}
    count.textContent=data.total;pagination.replaceChildren();
    if(page>1)pagination.append(pageButton('‹',page-1));
    for(let n=Math.max(1,page-2);n<=Math.min(data.pages,page+2);n++)pagination.append(pageButton(String(n),n));
    if(page<data.pages)pagination.append(pageButton('›',page+1));pagination.hidden=data.pages<=1;
    document.dispatchEvent(new CustomEvent('offers:rendered'));
   }catch(e){if(e.name!=='AbortError'){grid.replaceChildren();const p=document.createElement('p');p.className='notice notice-error';p.textContent=e.message;grid.append(p);}}
   finally{grid.setAttribute('aria-busy','false');}
  }
  function update(){page=1;clearTimeout(timer);timer=setTimeout(render,180);}
  searchForm.addEventListener('submit',e=>{e.preventDefault();update();});
  for(const input of [searchInput,cityInput,sidebarCity])input?.addEventListener('input',update);
  filtersForm.addEventListener('change',e=>{if(e.target.name==='availability[]')availabilityActive=true;update();});
  filtersForm.addEventListener('submit',e=>e.preventDefault());
  for(const b of document.querySelectorAll('[data-reset-filters],#reset-filters,#filters-reset'))b.addEventListener('click',e=>{e.preventDefault();searchForm.reset();filtersForm.reset();searchInput.value='';cityInput.value='';if(sidebarCity)sidebarCity.value='';filtersForm.querySelectorAll('[name="provider[]"]').forEach(x=>x.checked=false);availabilityActive=false;if(favoritesOnly?.matches('input'))favoritesOnly.checked=false;if(sortSelect)sortSelect.value='newest';update();});
  favoritesOnly?.addEventListener(favoritesOnly.matches('input')?'change':'click',()=>{if(!favoritesOnly.matches('input'))favoritesOnly.setAttribute('aria-pressed',String(!isFavoritesOnly()));update();});
  document.addEventListener('favorites:changed',()=>{if(isFavoritesOnly())update();});
  sortSelect?.addEventListener('change',()=>{
   if(sortSelect.value!=='distance'||position){update();return;}
   if(!navigator.geolocation){app.notify(app.t('Géolocalisation indisponible. Recherchez une ville.'));sortSelect.value='newest';return;}
   navigator.geolocation.getCurrentPosition(p=>{position=p.coords;update();},()=>{sortSelect.value='newest';app.notify(app.t('Position refusée. Recherchez une ville.'));},{timeout:10000,maximumAge:300000});
  });
  app.renderOffers=render;render();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initialize);else initialize();
})();
