/* Shared interface behaviour. No external JavaScript dependencies. */
(() => {
    'use strict';

    const app = window.FoodShare = window.FoodShare || {};
    app.readJSON = (id, fallback) => {
        try {
            const element = document.getElementById(id);
            return element ? JSON.parse(element.textContent) : fallback;
        } catch (error) {
            console.warn('FoodShare : les données de la page sont illisibles.', error);
            return fallback;
        }
    };
    app.escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[character]));
    app.normalize = (value) => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr').replace(/[-’']/g, ' ').trim();
    app.money = (value) => Number(value) === 0 ? app.t('Gratuit') : new Intl.NumberFormat(app.locale, { style: 'currency', currency: 'EUR' }).format(Number(value) || 0);
    app.localDate = (value) => {
        const [year, month, day] = String(value || '').slice(0, 10).split('-').map(Number);
        return new Date(year, month - 1, day);
    };
    app.dateLabel = (value) => {
        const date = app.localDate(value);
        if (Number.isNaN(date.getTime())) return app.t('Date à confirmer');
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        if (date.getTime() === today.getTime()) return app.t("Aujourd’hui");
        if (date.getTime() === tomorrow.getTime()) return app.t('Demain');
        return new Intl.DateTimeFormat(app.locale, { day: 'numeric', month: 'short' }).format(date);
    };
    app.timeLabel = (value) => {
        const [hour, minute] = String(value || '').split(':');
        if (!hour) return '';
        return `${Number(hour)}h${minute && minute !== '00' ? minute : ''}`;
    };
    app.pickupLabel = (offer) => `${app.dateLabel(offer.date)} ${app.timeLabel(offer.start_time)} - ${app.timeLabel(offer.end_time)}`;
    app.offers = app.readJSON('offers-data', []);
    app.session = app.readJSON('session-data', { user: null, csrf: '', favorites: [] });

    let toastTimer;
    app.notify = (message) => {
        const toast = document.getElementById('toast');
        if (!toast) return;
        clearTimeout(toastTimer);
        toast.textContent = message;
        toast.hidden = false;
        toast.classList.add('is-visible');
        toastTimer = setTimeout(() => {
            toast.classList.remove('is-visible');
            toast.hidden = true;
        }, 4200);
    };

    function initialize() {
        const menuToggle = document.getElementById('menu-toggle');
        const navigation = document.getElementById('main-nav');
        const filtersToggle = document.getElementById('filters-toggle');
        const filtersPanel = document.getElementById('filters-panel');
        const togglePanel = (trigger, panel, bodyClass) => {
            if (!trigger || !panel) return;
            trigger.addEventListener('click', () => {
                const open = trigger.getAttribute('aria-expanded') !== 'true';
                trigger.setAttribute('aria-expanded', String(open));
                panel.classList.toggle('is-open', open);
                if (bodyClass) document.body.classList.toggle(bodyClass, open);
            });
        };
        togglePanel(menuToggle, navigation, 'menu-open');
        togglePanel(filtersToggle, filtersPanel);

        navigation?.addEventListener('click', (event) => {
            if (!event.target.closest('a') || !menuToggle) return;
            menuToggle.setAttribute('aria-expanded', 'false');
            navigation.classList.remove('is-open');
            document.body.classList.remove('menu-open');
        });

        document.querySelectorAll('[data-search-focus], #header-search, .header-search').forEach((trigger) => {
            trigger.addEventListener('click', (event) => {
                const input = document.querySelector('#search-form [name="q"]');
                if (!input) return;
                event.preventDefault();
                input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                input.focus({ preventScroll: true });
            });
        });

        // Buttons control their own section without hiding its heading.
        document.querySelectorAll('[data-filter-toggle]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const contentId = trigger.getAttribute('aria-controls') || trigger.dataset.filterToggle;
                const content = document.getElementById(contentId);
                if (!content) return;
                const expanded = trigger.getAttribute('aria-expanded') !== 'false';
                trigger.setAttribute('aria-expanded', String(!expanded));
                content.hidden = expanded;
            });
        });

        const dialog = document.getElementById('offer-dialog');
        const content = document.getElementById('offer-dialog-content');
        let dialogOpener;

        function closeDialog() {
            if (!dialog) return;
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
            document.body.classList.remove('dialog-open');
            dialogOpener?.focus();
        }

        function showOffer(offer, opener) {
            if (!dialog || !content) return;
            const safe = app.escapeHTML;
            const loggedIn = Boolean(app.session.user);
            const beneficiary = loggedIn && app.session.user.role === 'beneficiaire';
            const quantity = Math.max(0, Number(offer.quantity) || 0);
            const pickup = app.pickupLabel(offer);
            const text = (value) => safe(app.t(value));
            let action;
            if(offer.available === false){action='<p class="notice">'+text('Cette offre n’est plus disponible.')+'</p>';}
            else if(!loggedIn){
                action = `<div class="detail-login"><strong>${text('Réservé aux bénéficiaires connectés')}</strong><p>${text('Vous devez vous connecter ou créer un compte bénéficiaire pour réserver cette offre.')}</p><div class="detail-actions"><a class="button button-primary" href="${safe(app.url('connexion.php'))}">${text('Se connecter')}</a><a class="button button-outline" href="${safe(app.url('inscription.php'))}">${text('Créer un compte')}</a><button class="button button-outline continue-explore" type="button" data-close-dialog>${text('Continuer à explorer les offres')}</button></div></div>`;
            }else if(!beneficiary){
                action=`<p class="detail-login">${text('La réservation est accessible aux comptes bénéficiaires. Votre compte vous permet de consulter les offres et de les enregistrer dans vos favoris.')}</p>`;
            }else if(quantity===0){
                action=`<p class="detail-login">${text('Cette offre n’est plus disponible.')}</p>`;
            }else{
                action=`<form class="detail-reservation" action="${safe(app.url('actions/reserver.php'))}" method="post"><input type="hidden" name="csrf_token" value="${safe(app.session.csrf)}"><input type="hidden" name="offre_id" value="${safe(offer.id)}"><label for="reservation-quantity">${text('Quantité')}</label><input id="reservation-quantity" name="quantite" type="number" value="1" min="1" max="${Math.min(99,quantity)}" required><button type="submit" class="button button-primary">${text('Réserver cette offre')}</button><p class="dialog-message" role="status" aria-live="polite"></p></form>`;
            }
            content.innerHTML = `<article class="offer-detail"><img class="detail-image" src="${safe(app.url(offer.image))}" alt="${safe(offer.title)}"><span class="detail-category">${safe(app.category(offer))}</span><h2 id="offer-dialog-title" class="detail-title">${safe(offer.title)}</h2><div class="detail-meta"><span>${safe(pickup)}</span><span> · ${safe(offer.city)} (${safe(offer.postal_code)})</span></div><p class="detail-description">${safe(offer.description)}</p><div class="detail-summary"><strong>${safe(app.money(offer.price))}</strong><span>${quantity} ${text('disponible(s)')}</span></div><p class="detail-payment">${text(Number(offer.price)===0?'Don gratuit, sans frais obligatoires. Aucun paiement en ligne.':'Aucun paiement en ligne. Les conditions de règlement sur place sont précisées dans l’offre.')}</p>${action}</article>`;
            const detailInfo=document.createElement('p');detailInfo.className='detail-meta';
            detailInfo.textContent=(offer.provider||'')+(offer.verified?' · '+app.t('Commerce vérifié'):'')+(offer.rating!=null?' · '+Number(offer.rating).toFixed(1)+'/5 ('+offer.reviews+')':'')+(offer.is_demo?' · '+app.t('Démonstration'):'');
            content.querySelector('.detail-description')?.before(detailInfo);
            for(const [label,value] of [[app.t('Allergènes'),offer.allergens],[app.t('Conservation'),offer.conservation],[app.t('Régime'),offer.regime]])if(value){const p=document.createElement('p');p.className='detail-meta';p.textContent=label+' : '+value;content.querySelector('.detail-description')?.after(p);}
            const quantityInput=content.querySelector('[name="quantite"]');
            if(quantityInput){const recap=document.createElement('output');recap.className='detail-meta';quantityInput.closest('form').append(recap);const refresh=()=>{recap.textContent=app.t('Récapitulatif')+' : '+quantityInput.value+' '+(offer.unit||'')+' · '+app.money(Number(quantityInput.value)*Number(offer.price));};quantityInput.addEventListener('input',refresh);refresh();}
            const view=new FormData();view.set('csrf_token',app.session.csrf);view.set('offre_id',offer.id);
            fetch(app.url('actions/vue.php'),{method:'POST',body:view,headers:{Accept:'application/json'}}).catch(()=>{});
            dialogOpener = opener;
            dialog.setAttribute('aria-labelledby', 'offer-dialog-title');
            if (!dialog.open) {
                if (typeof dialog.showModal === 'function') dialog.showModal();
                else dialog.setAttribute('open', '');
            }
            document.body.classList.add('dialog-open');
        }

        document.addEventListener('click', (event) => {
            const close = event.target.closest('[data-close-dialog]');
            if (close) { closeDialog(); return; }
            if (event.target.closest('[data-favorite-id]')) return;
            const trigger = event.target.closest('[data-offer-id]');
            if (!trigger) return;
            const offer = app.offers.find((item) => String(item.id) === String(trigger.dataset.offerId));
            if (!offer) return;
            event.preventDefault();
            showOffer(offer, trigger);
        });

        dialog?.addEventListener('click', (event) => {
            // Native dialog closes only when the pointer is outside its actual box.
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) closeDialog();
        });
        dialog?.addEventListener('close', () => document.body.classList.remove('dialog-open'));

        content?.addEventListener('submit', async (event) => {
            const form = event.target.closest('.detail-reservation');
            if (!form || !form.reportValidity()) return;
            event.preventDefault();
            const submit = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.dialog-message');
            submit.disabled = true;
            submit.textContent = 'Réservation en cours…';
            message.textContent = '';
            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const result = await response.json();
                if (!response.ok || result.success === false || result.error) throw new Error(result.message || result.error || 'La réservation n’a pas pu être enregistrée.');
                if (result.csrf) {
                    app.session.csrf = result.csrf;
                    document.querySelectorAll('input[name="csrf_token"]').forEach((input) => { input.value = result.csrf; });
                }
                const offer = app.offers.find((item) => String(item.id) === String(form.elements.offre_id.value));
                if (offer) offer.quantity = Math.max(0, Number(result.remaining_quantity ?? (Number(offer.quantity) - Number(form.elements.quantite.value))));
                message.textContent = result.message || 'Votre réservation est confirmée. Retrouvez-la dans votre compte.';
                submit.textContent = 'Réservation confirmée';
                form.querySelector('[name="quantite"]').disabled = true;
                app.notify(message.textContent);
                const ordersLink = document.createElement('a');
                ordersLink.href = app.url('commandes.php');
                ordersLink.className = 'text-link';
                ordersLink.textContent = 'Voir mes commandes';
                message.append(document.createTextNode(' '), ordersLink);
                app.renderOffers?.();
            } catch (error) {
                message.textContent = error.message === 'Failed to fetch' ? 'Connexion interrompue. Réessayez dans un instant.' : (error.message || 'Une erreur est survenue. Réessayez.');
                submit.disabled = false;
                submit.textContent = 'Réserver cette offre';
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            if (dialog?.open) closeDialog();
            if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
            navigation?.classList.remove('is-open');
            document.body.classList.remove('menu-open');
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
