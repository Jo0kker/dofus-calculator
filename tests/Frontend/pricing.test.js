import test from 'node:test';
import assert from 'node:assert/strict';
import { kamas, purchasedResources, resolvePrice } from '../../resources/js/pricing.js';

test('regroupe les achats de plusieurs recettes sans multiplier deux fois les quantités', () => {
    const source = { type: 'personal' };
    const ore = { id: 1, name: 'Fer', usedMethod: 'buy', usedPrice: 45, usedPriceSource: source };
    const intermediate = {
        id: 2, name: 'Alliage', usedMethod: 'craft', quantity: 3, craftCount: 2,
        craftTree: { ingredients: [{ ...ore, quantity: 8 }] },
    };
    const nodes = [
        { ...ore, quantity: 5 },
        { id: 3, usedMethod: 'craft', craftTree: { ingredients: [intermediate] } },
        { id: 4, name: 'Bois', usedMethod: 'buy', quantity: 4, usedPrice: 25 },
    ];
    const list = purchasedResources(nodes);
    assert.deepEqual(list.map(row => [row.name, row.quantity]), [['Fer', 13], ['Bois', 4]]);
    assert.equal(list[0].source.type, 'personal');
    assert.equal(list.reduce((sum, row) => sum + row.quantity * row.price, 0), 685);
    assert.equal(nodes[0].quantity, 5);
});

test('la liste reste copiable quand un prix manque et ne présente pas un prix nul comme gratuit', () => {
    const node = { id: 8, name: 'Cuivre', usedMethod: 'unavailable', quantity: 7, usedPrice: null };
    const [row] = purchasedResources([node]);
    assert.equal(row.quantity, 7);
    assert.equal(kamas(row.price), '–');
    assert.equal(kamas(0), '0 K');
    assert.deepEqual(purchasedResources(), []);
});

test('un prix personnel vaut uniquement pour le serveur et le mode choisis', () => {
    const data = {
        prices: [{ server_id: 1, price: 90 }, { server_id: 2, price: 95 }, { server_id: 3, price: 100 }],
        personal_prices: [{ server_id: 1, price: 50 }, { server_id: 2, price: 60 }],
        price_preferences: [{ server_id: 1, mode: 'personal' }, { server_id: 3, mode: 'personal' }],
    };
    assert.deepEqual(resolvePrice(data, 1), { price: 50, source: { type: 'personal' } });
    assert.equal(resolvePrice(data, 2).price, 95);
    assert.equal(resolvePrice(data, 3).source.isFallback, true);
    assert.equal(resolvePrice(data, 3).price, 100);
    assert.equal(resolvePrice(data, 4).price, null);
});
