import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';

export function useCatalogFilters(props, routeName, defaults) {
    const initial = () => Object.fromEntries(Object.entries(defaults).map(([field, fallback]) =>
        [field, props.filters?.[field] ?? fallback],
    ));
    const filters = reactive(initial());
    const invalid = computed(() => {
        const { min_level: min, max_level: max } = filters;
        if ([min, max].some(value => value !== '' && (!Number.isInteger(+value) || +value < 1 || +value > 200))) {
            return 'Le niveau doit être compris entre 1 et 200.';
        }
        return min && max && +min > +max ? 'Le niveau minimum dépasse le maximum.' : '';
    });
    let timer;
    let pending;
    function cancel() {
        clearTimeout(timer);
        pending?.cancel();
        pending = null;
    }
    function apply() {
        cancel();
        if (invalid.value) return;
        const params = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
        router.get(route(routeName), params, {
            preserveState: true, preserveScroll: true, replace: true,
            onCancelToken: token => { pending = token; },
        });
    }
    function schedule() {
        cancel();
        timer = setTimeout(apply, 350);
    }
    function reset() {
        Object.assign(filters, defaults);
        apply();
    }
    watch(() => props.filters, () => Object.assign(filters, initial()));
    onBeforeUnmount(cancel);
    return { filters, invalid, apply, schedule, reset };
}
