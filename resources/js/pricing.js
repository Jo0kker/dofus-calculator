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
