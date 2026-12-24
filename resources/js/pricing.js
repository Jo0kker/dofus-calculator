const formatter = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

export function kamas(value) {
    return value == null ? '–' : formatter.format(value) + ' K';
}

export function resolvePrice(item, serverId) {
    const onServer = entry => (entry.server_id ?? entry.server?.id) === serverId;
    const personalMode = item.price_preferences?.find(onServer)?.mode === 'personal';
    const personal = personalMode && item.personal_prices?.find(onServer);
    if (personal) return { price: personal.price, source: { type: 'personal' } };
    const market = item.prices?.find(onServer);
    if (!market) return { price: null, source: null };
    return {
        price: market.price,
        source: { type: 'community', contributor: market.user, isFallback: personalMode },
    };
}

// Une même ressource peut être achetée pour plusieurs branches du craft.
export function purchasedResources(nodes = []) {
    const purchases = new Map();
    function visit(entries) {
        for (const node of entries) {
            if (node.usedMethod === 'craft' && node.craftTree) {
                visit(node.craftTree.ingredients);
                continue;
            }

            const existing = purchases.get(node.id);
            if (existing) {
                existing.quantity += node.quantity;
            } else {
                purchases.set(node.id, {
                    id: node.id, name: node.name, image_url: node.image_url,
                    quantity: node.quantity, price: node.usedPrice, source: node.usedPriceSource,
                });
            }
        }
    }

    visit(nodes);
    return [...purchases.values()];
}
