/* Cartes, graphiques et import explicite des favoris du navigateur. */
(() => {
'use strict';
function initialize(){
 const app=window.FoodShare;if(!app)return;
 const status=document.querySelector('[data-map-status]');
 const picker=document.querySelector('[data-location-picker]');
 const lat=document.getElementById('latitude'),lng=document.getElementById('longitude');
 if(picker&&window.L){
  const map=L.map(picker).setView([0,0],2);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(map);
  let marker;
  function setPosition(a,b,write=true){
   if(!Number.isFinite(a)||!Number.isFinite(b)||Math.abs(a)>90||Math.abs(b)>180)return;
   if(write){lat.value=a.toFixed(6);lng.value=b.toFixed(6);}
   if(!marker){marker=L.marker([a,b],{draggable:true,icon:L.divIcon({className:'foodshare-marker',html:'<span style="display:block;background:#218b5a;border:3px solid white;border-radius:50%;width:24px;height:24px"></span>',iconSize:[24,24]})}).addTo(map);marker.on('dragend',()=>{const p=marker.getLatLng();setPosition(p.lat,p.lng);});}
   marker.setLatLng([a,b]);map.setView([a,b],Math.max(map.getZoom(),13));
  }
  if(lat.value!==''&&lng.value!=='')setPosition(Number(lat.value),Number(lng.value),false);
  map.on('click',e=>setPosition(e.latlng.lat,e.latlng.lng));
  for(const input of [lat,lng])input.addEventListener('change',()=>{if(lat.value!==''&&lng.value!=='')setPosition(Number(lat.value),Number(lng.value),false);});
  document.querySelector('[data-locate-picker]')?.addEventListener('click',()=>{
   if(!navigator.geolocation){status.textContent=app.t('Utilisez la carte ou saisissez vos coordonnées.');return;}
   navigator.geolocation.getCurrentPosition(p=>{setPosition(p.coords.latitude,p.coords.longitude);status.textContent=app.t('Position sélectionnée. Vérifiez le lieu de retrait avant d’enregistrer.');},()=>{status.textContent=app.t('Position refusée. Cliquez sur la carte ou saisissez vos coordonnées.');},{timeout:10000,maximumAge:0});
  });
 }else if(picker&&status)status.textContent=app.t('La carte n’a pas pu être chargée. La saisie manuelle des coordonnées reste disponible.');
 const nearbyForm=document.querySelector('[data-nearby-form]');
 if(nearbyForm){
  const result=document.querySelector('[data-nearby-results]'),message=document.querySelector('[data-nearby-status]'),panel=document.querySelector('[data-nearby-map]');
  let position=null,map=null,markers=null;
  if(window.L){map=L.map(panel).setView([0,0],2);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(map);markers=L.layerGroup().addTo(map);}
  async function search(){
   message.textContent=app.t('Recherche en cours…');
   const params=new URLSearchParams(new FormData(nearbyForm));if(position){params.set('lat',position.latitude);params.set('lng',position.longitude);}
   try{
    const response=await fetch(app.url('actions/donneurs-proches.php')+'?'+params,{headers:{Accept:'application/json'}});
    const data=await response.json();if(!response.ok)throw Error(data.error||app.t('Recherche indisponible.'));
    result.replaceChildren();markers?.clearLayers();const points=[];
    for(const donor of data.donors){
     const article=document.createElement('article'),title=document.createElement('h3'),details=document.createElement('p'),link=document.createElement('a');
     title.textContent=donor.nom_public;details.textContent=donor.etablissement+' · '+donor.ville+' · '+donor.offres+' '+app.t('offres disponibles')+(donor.distance!=null?' · '+donor.distance+' km':'');
     link.href=donor.url;link.className='text-link';link.textContent=app.t('Voir les offres');article.append(title,details,link);result.append(article);
     if(map&&donor.latitude!=null&&donor.longitude!=null){
      const point=[Number(donor.latitude),Number(donor.longitude)];points.push(point);
      const popup=document.createElement('div'),name=document.createElement('strong'),copy=details.cloneNode(true),anchor=link.cloneNode(true);name.textContent=donor.nom_public;popup.append(name,copy,anchor);
      L.circleMarker(point,{radius:9,color:'#164b35',fillColor:'#218b5a',fillOpacity:.9}).bindPopup(popup).addTo(markers);
     }
    }
    if(position&&map){map.setView([position.latitude,position.longitude],12);L.circleMarker([position.latitude,position.longitude],{radius:6,color:'#b96c13'}).addTo(markers);}
    else if(map&&points.length)map.fitBounds(points,{padding:[35,35],maxZoom:14});
    message.textContent=data.donors.length+' '+app.t('donneur(s) disponible(s). Les particuliers restent localisés par ville.');
   }catch(e){message.textContent=e.message;result.replaceChildren();}
  }
  nearbyForm.addEventListener('submit',e=>{e.preventDefault();search();});
  document.querySelector('[data-nearby-locate]').addEventListener('click',()=>{
   if(!navigator.geolocation){message.textContent=app.t('Recherchez une ville.');return;}
   navigator.geolocation.getCurrentPosition(p=>{position=p.coords;nearbyForm.elements.city.value='';search();},()=>{message.textContent=app.t('Position refusée. Recherchez votre ville.');},{timeout:10000,maximumAge:300000});
  });
  if(nearbyForm.elements.city.value)search();
 }
 const stats=app.readJSON('statistics-data',null);
 if(stats&&window.Chart){
  for(const canvas of document.querySelectorAll('[data-chart]')){
   const key=canvas.dataset.chart,rows=stats[key]||[];let labels=rows.map(r=>r.label),datasets;
   if(key==='impact'){
    labels=[...new Set(rows.map(r=>r.label))];datasets=[...new Set(rows.map(r=>r.unite))].map((unit,i)=>({label:unit,data:labels.map(label=>Number(rows.find(r=>r.label===label&&r.unite===unit)?.value||0)),backgroundColor:['#218b5a','#b96c13','#559ac7'][i%3],borderColor:['#218b5a','#b96c13','#559ac7'][i%3]}));
   }else datasets=[{label:app.t('Total'),data:rows.map(r=>Number(r.value)),backgroundColor:key==='statuses'?['#218b5a','#b96c13','#559ac7','#d66b6b','#8871b1','#8c956b']:'#218b5a',borderColor:'#218b5a',borderWidth:2}];
   const color=getComputedStyle(document.documentElement).getPropertyValue('--text').trim();
   new Chart(canvas,{type:key==='statuses'?'doughnut':(key==='impact'?'line':'bar'),data:{labels,datasets},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:key==='statuses'||key==='impact',labels:{color}}},scales:key==='statuses'?{}:{x:{ticks:{color}},y:{beginAtZero:true,ticks:{precision:0,color}}}}});
  }
 }
 for(const button of document.querySelectorAll('[data-sync-favorites]'))button.addEventListener('click',async()=>{
  const status=document.querySelector('[data-sync-status]');button.disabled=true;
  try{
   const ids=JSON.parse(localStorage.getItem('foodshare:favorites')||'[]');if(!Array.isArray(ids)||!ids.length){status.textContent=app.t('Aucun favori à importer sur ce navigateur.');return;}
   const body=new FormData();body.set('csrf_token',app.session.csrf);for(const id of ids.slice(0,100))body.append('ids[]',id);
   const response=await fetch(app.url('actions/sync-favoris.php'),{method:'POST',body,headers:{Accept:'application/json'}});const data=await response.json();if(!response.ok)throw Error(data.error);
   localStorage.setItem('foodshare:favorites',JSON.stringify(ids.slice(100)));location.reload();
  }catch(e){status.textContent=e.message;}finally{button.disabled=false;}
 });
}
if(document.readyState==='complete')initialize();else document.addEventListener('DOMContentLoaded',initialize,{once:true});
})();
