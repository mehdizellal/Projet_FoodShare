/* Combined catalogue filters and six offers per page. */
(() => {
    'use strict';

    function initialize() {
        const app = window.FoodShare;
        const grid = document.getElementById('offers-grid');
        const template = document.getElementById('offer-card-template');
        const searchForm = document.getElementById('search-form');
        const filtersForm = document.getElementById('filters-form');
        if (!app || !grid || !template || !searchForm || !filtersForm) return;

        const count = document.getElementById('offer-count');
        const countLabel = document.getElementById('offer-count-label');
        const pagination = document.getElementById('pagination');
        const sortSelect = document.getElementById('sort-offers') || document.getElementById('sort');
        const favoritesOnly = document.getElementById('favorites-only');
        const availabilityHint = document.getElementById('availability-hint');
        const searchInput = searchForm.querySelector('[name="q"]');
        const cityInput = searchForm.querySelector('[name="city"]');
        const sidebarCity = document.getElementById('sidebar-city') || filtersForm.querySelector('[name="sidebar-city"]');
        const pageSize = 6;
        let page = 1;
        let availabilityActive = false;
        let position = null;
        let locationRequest = 0;
        let renderTimer;
        let resetting = false;
        let previousSort = sortSelect?.value || 'newest';

        const checked = (name) => Array.from(filtersForm.querySelectorAll(`input[name="${name}"]:checked`), (input) => input.value);
        const selectedCategory = () => filtersForm.querySelector('[name="category"]:checked')?.value || 'all';
        const isFavoritesOnly = () => favoritesOnly && (favoritesOnly.matches('input') ? favoritesOnly.checked : favoritesOnly.getAttribute('aria-pressed') === 'true');

        function distance(offer) {
            if (!position || offer.latitude == null || offer.longitude == null || !Number.isFinite(Number(offer.latitude)) || !Number.isFinite(Number(offer.longitude))) return Infinity;
            const radians = (value) => value * Math.PI / 180;
            const deltaLatitude = radians(Number(offer.latitude) - position.latitude);
            const deltaLongitude = radians(Number(offer.longitude) - position.longitude);
            const a = Math.sin(deltaLatitude / 2) ** 2 + Math.cos(radians(position.latitude)) * Math.cos(radians(Number(offer.latitude))) * Math.sin(deltaLongitude / 2) ** 2;
            return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function available(offer, values) {
            if (!availabilityActive || values.length === 0) return true;
            const date = app.localDate(offer.date);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const tomorrow = new Date(today);
            tomorrow.setDate(tomorrow.getDate() + 1);
            const weekEnd = new Date(today);
            // app.t("Cette semaine") includes today and ends on Sunday.
            weekEnd.setDate(weekEnd.getDate() + (7 - weekEnd.getDay()) % 7);
            return values.some((value) => {
                if (value === 'today') return date.getTime() === today.getTime();
                if (value === 'tomorrow') return date.getTime() === tomorrow.getTime();
                if (value === 'week') return date >= today && date <= weekEnd;
                return false;
            });
        }

        function getOffers() {
            const terms = app.normalize(searchInput?.value).split(/\s+/).filter(Boolean);
            const city = app.normalize(cityInput?.value);
            const additionalCity = app.normalize(sidebarCity?.value);
            const category = selectedCategory();
            const availability = checked('availability[]');
            const providers = checked('provider[]');
            const favorites = app.favorites || new Set((app.session.favorites || []).map(String));

            const offers = app.offers.filter((offer) => {
                const haystack = app.normalize([offer.title, offer.description, offer.category, offer.category_slug, offer.city, offer.postal_code].join(' '));
                const location = app.normalize(`${offer.city} ${offer.postal_code}`);
                return Number(offer.quantity)>0 && terms.every((term) => haystack.includes(term))
                    && (!city || location.includes(city))
                    && (!additionalCity || location.includes(additionalCity))
                    && (category === 'all' || category === '' || category === 'toutes' || offer.category_slug === category)
                    && available(offer, availability)
                    && (providers.length === 0 || providers.includes(offer.provider_type))
                    && (!isFavoritesOnly() || favorites.has(String(offer.id)));
            });

            offers.sort((first, second) => {
                const selected = sortSelect?.value || 'newest';
                if (selected === 'price_asc') return Number(first.price) - Number(second.price) || Number(first.id) - Number(second.id);
                if (selected === 'price_desc') return Number(second.price) - Number(first.price) || Number(first.id) - Number(second.id);
                if (selected === 'distance' && position) return distance(first) - distance(second) || Number(first.id) - Number(second.id);
                const firstDate = new Date(String(first.created_at).replace(' ', 'T')).getTime() || 0;
                const secondDate = new Date(String(second.created_at).replace(' ', 'T')).getTime() || 0;
                return selected === 'oldest' ? firstDate - secondDate || Number(second.id) - Number(first.id) : secondDate - firstDate || Number(first.id) - Number(second.id);
            });
            return offers;
        }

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
            return fragment;
        }

        function pageButton(label, number, active = false, accessibleLabel) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.className = active ? 'page-button is-active' : 'page-button';
            if (active) button.setAttribute('aria-current', 'page');
            if (accessibleLabel) button.setAttribute('aria-label', accessibleLabel);
            button.addEventListener('click', () => {
                page = number;
                render();
                document.querySelector('.offers-toolbar, .results-header')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
            return button;
        }

        function render() {
            const offers = getOffers();
            const pages = Math.max(1, Math.ceil(offers.length / pageSize));
            page = Math.min(page, pages);
            const fragment = document.createDocumentFragment();
            const start = (page - 1) * pageSize;
            offers.slice(start, start + pageSize).forEach((offer, index) => fragment.append(createCard(offer, start + index)));
            if (!offers.length) {
                const empty = document.createElement('div');
                empty.className = 'empty-state';
                const title = document.createElement('h3');
                title.textContent = app.t("Aucune offre ne correspond à votre recherche");
                const text = document.createElement('p');
                text.textContent = app.t("Essayez une autre ville ou réinitialisez vos filtres pour découvrir les offres disponibles.");
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'button button-outline';
                button.textContent = app.t("Réinitialiser les filtres");
                button.addEventListener('click', reset);
                empty.append(title, text, button);
                fragment.append(empty);
            }
            grid.replaceChildren(fragment);
            const offerLabel = app.t(offers.length === 1 ? app.t("offre disponible") : app.t("offres disponibles"));
            if (count) count.textContent = countLabel ? String(offers.length) : `${offers.length} ${offerLabel}`;
            if (countLabel) countLabel.textContent = offerLabel;
            if (pagination) {
                pagination.replaceChildren();
                pagination.hidden = pages <= 1;
                if (page > 1) pagination.append(pageButton('‹', page - 1, false, app.t("Page précédente")));
                for (let number = 1; number <= pages; number += 1) pagination.append(pageButton(String(number), number, number === page, `${app.t('Page')} ${number}`));
                if (page < pages) pagination.append(pageButton('›', page + 1, false, app.t("Page suivante")));
            }
            if (availabilityHint) availabilityHint.hidden = availabilityActive;
            document.dispatchEvent(new CustomEvent('offers:rendered', { detail: { count: offers.length, page } }));
        }

        function update(immediate = true) {
            page = 1;
            clearTimeout(renderTimer);
            if (immediate) render();
            else renderTimer = setTimeout(render, 160);
        }

        function reset(event) {
            event?.preventDefault();
            if (resetting) return;
            resetting = true;
            searchForm.reset();
            filtersForm.reset();
            resetting = false;
            if (searchInput) searchInput.value = '';
            if (cityInput) cityInput.value = '';
            if (sidebarCity) sidebarCity.value = '';
            const category = filtersForm.querySelector('[name="category"][value="all"], [name="category"][value=""]');
            if (category) category.checked = true;
            filtersForm.querySelectorAll('[name="provider[]"]').forEach((input) => { input.checked = false; });
            filtersForm.querySelectorAll('[name="availability[]"]').forEach((input) => { input.checked = input.value === 'today'; });
            availabilityActive = false;
            if (favoritesOnly?.matches('input')) favoritesOnly.checked = false;
            else favoritesOnly?.setAttribute('aria-pressed', 'false');
            if (sortSelect) sortSelect.value = 'newest';
            previousSort = 'newest';
            locationRequest += 1;
            update();
        }

        searchForm.addEventListener('submit', (event) => { event.preventDefault(); update(); });
        searchInput?.addEventListener('input', () => update(false));
        cityInput?.addEventListener('input', () => update(false));
        sidebarCity?.addEventListener('input', () => update(false));
        filtersForm.addEventListener('submit', (event) => event.preventDefault());
        filtersForm.addEventListener('change', (event) => {
            if (event.target.name === 'availability[]') availabilityActive = true;
            update();
        });
        document.querySelectorAll('[data-reset-filters], #reset-filters, #filters-reset').forEach((button) => button.addEventListener('click', reset));
        filtersForm.addEventListener('reset', (event) => {
            // Native reset events can also originate from form.reset().
            if (!resetting) { event.preventDefault(); reset(); }
        });
        favoritesOnly?.addEventListener(favoritesOnly.matches('input') ? 'change' : 'click', () => {
            if (!favoritesOnly.matches('input')) favoritesOnly.setAttribute('aria-pressed', String(favoritesOnly.getAttribute('aria-pressed') !== 'true'));
            update();
        });
        document.addEventListener('favorites:changed', () => { if (isFavoritesOnly()) update(); });

        sortSelect?.addEventListener('change', () => {
            const selected = sortSelect.value;
            locationRequest += 1;
            const request = locationRequest;
            if (selected !== 'distance' || position) {
                previousSort = selected;
                update();
                return;
            }
            if (!navigator.geolocation) {
                sortSelect.value = previousSort;
                app.notify(app.t("La géolocalisation n’est pas disponible dans ce navigateur. Recherchez une ville pour trouver une offre proche."));
                return;
            }
            app.notify(app.t("Autorisez votre position pour afficher les offres les plus proches."));
            navigator.geolocation.getCurrentPosition((result) => {
                if (request !== locationRequest || sortSelect.value !== 'distance') return;
                position = result.coords;
                previousSort = 'distance';
                update();
                app.notify(app.t("Les offres sont triées selon votre position."));
            }, () => {
                if (request !== locationRequest) return;
                sortSelect.value = previousSort;
                app.notify(app.t("Votre position n’a pas pu être obtenue. Vous pouvez rechercher une ville ou un code postal."));
            }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
        });

        app.renderOffers = render;
        render();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
