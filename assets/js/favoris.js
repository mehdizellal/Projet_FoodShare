/* Visitor favourites stay on this browser; accounts use the protected PHP action. */
(() => {
    'use strict';

    function initialize() {
        const app = window.FoodShare;
        if (!app) return;
        const storageKey = 'foodshare:favorites';
        const authenticated = Boolean(app.session.user);
        const pending = new Set();
        let stored = [];
        if (!authenticated) {
            try {
                const value = JSON.parse(localStorage.getItem(storageKey) || '[]');
                if (Array.isArray(value)) stored = value;
            } catch (error) {
                // Private mode and disabled storage still allow favourites for this visit.
                stored = [];
            }
        }
        app.favorites = new Set((authenticated ? app.session.favorites || [] : stored).map(String));

        function syncButtons() {
            document.querySelectorAll('[data-favorite-id]').forEach((button) => {
                const id = String(button.dataset.favoriteId);
                const active = app.favorites.has(id);
                const offer = app.offers.find((item) => String(item.id) === id);
                button.setAttribute('aria-pressed', String(active));
                button.classList.toggle('is-favorite', active);
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-label', `${app.t(active ? app.t("Retirer des favoris") : app.t("Ajouter aux favoris"))} : ${offer?.title || app.t('cette offre')}`);
                button.disabled = pending.has(id);
            });
            document.querySelectorAll('[data-favorites-count]').forEach((element) => { element.textContent = String(app.favorites.size); });
        }

        function announce() {
            syncButtons();
            document.dispatchEvent(new CustomEvent('favorites:changed', { detail: { ids: Array.from(app.favorites) } }));
        }

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-favorite-id]');
            if (!button) return;
            event.preventDefault();
            event.stopPropagation();
            const id = String(button.dataset.favoriteId);
            if (pending.has(id)) return;
            const add = !app.favorites.has(id);

            if (authenticated) {
                pending.add(id);
                syncButtons();
                try {
                    const body = new FormData();
                    body.set('csrf_token', app.session.csrf || '');
                    body.set('offre_id', id);
                    const response = await fetch(app.url('actions/toggle_favori.php'), { method: 'POST', body, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    const result = await response.json();
                    if (!response.ok || result.success === false || result.error) throw new Error(result.message || result.error || app.t("Impossible de modifier vos favoris."));
                    const active = typeof result.favorite === 'boolean' ? result.favorite : add;
                    if (active) app.favorites.add(id);
                    else app.favorites.delete(id);
                    app.notify(active ? app.t("Offre ajoutée à vos favoris.") : app.t("Offre retirée de vos favoris."));
                } catch (error) {
                    app.notify(error.message === 'Failed to fetch' ? app.t("Connexion interrompue. Vos favoris n’ont pas été modifiés.") : error.message);
                } finally {
                    pending.delete(id);
                    announce();
                }
                return;
            }

            if (add) app.favorites.add(id);
            else app.favorites.delete(id);
            try { localStorage.setItem(storageKey, JSON.stringify(Array.from(app.favorites))); }
            catch (error) { /* Keep the in-memory selection when storage is unavailable. */ }
            app.notify(add ? app.t("Offre ajoutée à vos favoris.") : app.t("Offre retirée de vos favoris."));
            announce();
        });

        document.addEventListener('offers:rendered', syncButtons);
        window.addEventListener('storage', (event) => {
            if (authenticated || event.key !== storageKey) return;
            try {
                const value = JSON.parse(event.newValue || '[]');
                if (!Array.isArray(value)) return;
                app.favorites = new Set(value.map(String));
                announce();
            } catch (error) { /* Ignore malformed values from other tabs. */ }
        });
        syncButtons();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
