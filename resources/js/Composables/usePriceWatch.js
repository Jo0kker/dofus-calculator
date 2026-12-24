import { provide, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

export const priceWatchKey = Symbol('price-watch');

export function providePriceWatch() {
    const key = 'dofus-calculator.desktop.price-watch.v2.' + usePage().props.auth.user.id;
    const entries = ref([]);
    const stored = ref(true);

    if (typeof window !== 'undefined') {
        try {
            const saved = JSON.parse(window.localStorage.getItem(key) || '[]');
            // Seuls les objectifs appartiennent au navigateur. Les prix changent de serveur.
            entries.value = saved.filter(entry => Number.isSafeInteger(entry?.id) && entry.id > 0)
                .map(({ id, target }) => ({ id, target: Number(target) > 0 ? Number(target) : null }));
        } catch {
            stored.value = false;
        }
    }

    watch(entries, () => {
        try {
            window.localStorage.setItem(key, JSON.stringify(entries.value));
            stored.value = true;
        } catch {
            stored.value = false;
        }
    }, { deep: true });

    provide(priceWatchKey, { entries, stored });
    return id => {
        if (Number.isSafeInteger(id) && id > 0 && !entries.value.some(entry => entry.id === id)) {
            entries.value.unshift({ id, target: null });
        }
    };
}
