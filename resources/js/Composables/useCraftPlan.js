import { computed, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import { purchasedResources, resolvePrice } from '@/pricing';

export function useCraftPlan(item, serverId, listParams) {
    const count = ref(Number(listParams?.get('crafts')) || 1);
    const validCount = computed(() => Number.isSafeInteger(count.value) && count.value > 0 && count.value <= 99999);
    const recipe = computed(() => item.value.recipe);
    const amount = computed(() => validCount.value && recipe.value ? count.value * recipe.value.quantity_produced : null);
    const manual = ref(listParams?.get('mode') === 'manual');
    const ingredients = computed(() => (recipe.value?.ingredients ?? []).map(ingredient => ({
        ...ingredient, ...resolvePrice(ingredient, serverId.value),
    })));
    const omitted = new Set(listParams?.get('omit')?.split(',').map(Number));
    const excluded = ref(ingredients.value.filter(entry => omitted.has(entry.id)).map(entry => entry.id));
    const result = ref(null);
    const loading = ref(!manual.value && !!serverId.value && !!recipe.value);
    const error = ref(false);
    const retry = ref(0);
    const requestedCount = computed(() => !manual.value && validCount.value ? count.value : null);

    // Les quantités du serveur tiennent déjà compte des lots de chaque sous-recette.
    const resources = computed(() => {
        if (!validCount.value) return [];
        if (manual.value || !serverId.value) {
            return ingredients.value.filter(entry => !excluded.value.includes(entry.id))
                .map(entry => ({ ...entry, quantity: entry.pivot.quantity * count.value }));
        }
        return purchasedResources(result.value?.craftTree?.ingredients);
    });
    const subtotal = computed(() => resources.value.reduce((sum, entry) =>
        sum + (entry.price ?? 0) * entry.quantity, 0));
    const total = computed(() => {
        if (!validCount.value || !ingredients.value.length) return null;
        if (!manual.value) return result.value?.craftCost ?? null;
        return resources.value.some(entry => entry.price == null) ? null : subtotal.value;
    });

    onMounted(() => {
        watch([serverId, recipe, retry, requestedCount], ([server, current, , crafts], [,,, previous], cleanup) => {
            result.value = null;
            error.value = false;
            loading.value = !!(server && current && crafts);
            if (!loading.value) return;

            const controller = new AbortController();
            const timer = setTimeout(async () => {
                try {
                    const response = await axios.get(route('items.calculate-recursive', item.value.id), {
                        params: { server_id: server, crafts }, signal: controller.signal, timeout: 20000,
                    });
                    if (!controller.signal.aborted) result.value = response.data;
                } catch {
                    if (!controller.signal.aborted) error.value = true;
                } finally {
                    if (!controller.signal.aborted) loading.value = false;
                }
            }, previous && previous !== crafts ? 180 : 0);
            cleanup(() => {
                clearTimeout(timer);
                controller.abort();
            });
        }, { immediate: true });
    });

    return { count, validCount, amount, manual, ingredients, excluded, result, resources, subtotal, total, loading, error, retry };
}
