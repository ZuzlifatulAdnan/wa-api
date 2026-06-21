import { defineStore } from 'pinia';
import api from '../lib/api';

const DEFAULTS = {
    site_name: 'WA-API',
    site_tagline: 'Gateway WhatsApp API milikmu sendiri',
    site_footer: '',
    logo_url: null,
    favicon_url: null,
    brand_color: '#10b981',
    payment_enabled: false,
    payment_provider: 'none',
};

/**
 * Public site branding (name, logo, favicon, accent colour). Fetched once on
 * app start from the unauthenticated /branding endpoint and applied to the
 * document <title>, favicon and theme colour.
 */
export const useBrandingStore = defineStore('branding', {
    state: () => ({ ...DEFAULTS, loaded: false }),
    getters: {
        name: (s) => s.site_name || DEFAULTS.site_name,
        tagline: (s) => s.site_tagline || DEFAULTS.site_tagline,
        // `{year}` / `{{ year }}` is substituted with the current year so the
        // copyright stays correct automatically without anyone editing it.
        footer: (s) => (s.site_footer || '').replace(/\{\{?\s*year\s*\}?\}/gi, String(new Date().getFullYear())),
        logo: (s) => s.logo_url,
        color: (s) => s.brand_color || DEFAULTS.brand_color,
    },
    actions: {
        async load() {
            try {
                const { data } = await api.get('/branding');
                this.$patch({ ...data, loaded: true });
            } catch (_) {
                this.loaded = true;
            }
            this.apply();
        },
        /** Apply name/favicon/theme-colour to the document head. */
        apply() {
            if (typeof document === 'undefined') return;

            document.title = this.name;

            if (this.favicon_url) {
                let link = document.querySelector("link[rel~='icon']");
                if (!link) {
                    link = document.createElement('link');
                    link.rel = 'icon';
                    document.head.appendChild(link);
                }
                link.href = this.favicon_url;
            }

            const theme = document.querySelector("meta[name='theme-color']");
            if (theme) theme.setAttribute('content', this.color);
        },
        /** Re-pull after an admin saves changes, so the tab updates live. */
        async refresh() {
            await this.load();
        },
    },
});
