<script setup>
import { computed, ref } from 'vue';
import DesktopAppShell from '@/Components/Desktop/Apps/DesktopAppShell.vue';

const display = ref('0');
const result = ref(null);
const error = ref('');

const buttons = [
    ['7', '8', '9', '÷'],
    ['4', '5', '6', '×'],
    ['1', '2', '3', '-'],
    ['0', '.', 'C', '+'],
];

const expression = computed(() => display.value.replace(/×/g, '*').replace(/÷/g, '/'));

const append = (value) => {
    error.value = '';

    if (value === 'C') {
        display.value = '0';
        result.value = null;
        return;
    }

    if (display.value === '0' && /[0-9.]/.test(value)) {
        display.value = value;
        return;
    }

    display.value += value;
};

const backspace = () => {
    error.value = '';
    display.value = display.value.length > 1 ? display.value.slice(0, -1) : '0';
};

const parseExpression = (tokens) => {
    let i = 0;

    const parseExpr = () => {
        let left = parseTerm();
        while (i < tokens.length && (tokens[i] === '+' || tokens[i] === '-')) {
            const op = tokens[i++];
            const right = parseTerm();
            left = op === '+' ? left + right : left - right;
        }
        return left;
    };

    const parseTerm = () => {
        let left = parseFactor();
        while (i < tokens.length && (tokens[i] === '*' || tokens[i] === '/')) {
            const op = tokens[i++];
            const right = parseFactor();
            if (op === '/' && right === 0) throw new Error('Division par zéro');
            left = op === '*' ? left * right : left / right;
        }
        return left;
    };

    const parseFactor = () => {
        if (tokens[i] === '(') {
            i++;
            const val = parseExpr();
            if (tokens[i] !== ')') throw new Error('Parenthèse manquante');
            i++;
            return val;
        }
        let num = '';
        let hasDot = false;
        if (tokens[i] === '-') { num += '-'; i++; }
        while (i < tokens.length && /[0-9.]/.test(tokens[i])) {
            if (tokens[i] === '.') {
                if (hasDot) throw new Error('Nombre invalide');
                hasDot = true;
            }
            num += tokens[i++];
        }
        if (!num || num === '-') throw new Error('Nombre invalide');
        return parseFloat(num);
    };

    const value = parseExpr();
    if (i !== tokens.length) throw new Error('Calcul invalide');
    return value;
};

const calculate = () => {
    error.value = '';

    const tokens = expression.value.replace(/\s/g, '').split('');

    if (!tokens.length || !/^[0-9+\-*/().]+$/.test(tokens.join(''))) {
        error.value = 'Calcul invalide';
        return;
    }

    try {
        const value = parseExpression(tokens);
        if (!Number.isFinite(value)) {
            error.value = 'Résultat invalide';
            return;
        }
        result.value = Math.round(value * 100) / 100;
        display.value = String(result.value);
    } catch (e) {
        error.value = e.message || 'Calcul invalide';
    }
};

const formatKamas = (value) => new Intl.NumberFormat('fr-FR').format(Number(value || 0));
</script>

<template>
    <DesktopAppShell title="Calculette" subtitle="Pour les calculs rapides de prix, ressources et marges.">
        <div class="calculator">
            <div class="screen">
                <div class="expression">{{ display }}</div>
                <div class="hint">{{ error || (result !== null ? `${formatKamas(result)} K` : 'Entrée en kamas') }}</div>
            </div>

            <div class="grid grid-cols-4 gap-2">
                <template v-for="row in buttons" :key="row.join('-')">
                    <button
                        v-for="button in row"
                        :key="button"
                        type="button"
                        class="calc-button"
                        :class="/[+\-×÷]/.test(button) ? 'operator' : ''"
                        @click="append(button)"
                    >
                        {{ button }}
                    </button>
                </template>
                <button type="button" class="calc-button" @click="append('(')">(</button>
                <button type="button" class="calc-button" @click="append(')')">)</button>
                <button type="button" class="calc-button" @click="backspace">⌫</button>
                <button type="button" class="calc-button equals" @click="calculate">=</button>
            </div>
        </div>
    </DesktopAppShell>
</template>

<style scoped>
.calculator { max-width: 22rem; margin-inline: auto; }
.screen { margin-bottom: .85rem; padding: 1rem; text-align: right; border-radius: .7rem; background: var(--action); color: white; }
.expression { min-height: 2rem; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; font-size: 1.65rem; font-weight: 700; }
.hint { margin-top: .2rem; min-height: 1rem; font-size: .8rem; }
.calc-button { min-height: 3rem; background: var(--surface); border-radius: .6rem; border: 1px solid var(--line); font-size: 1.1rem; font-weight: 700; }
.operator { background: var(--tint); color: var(--pine); }
.equals { background: var(--gold); color: var(--midnight); }
.calc-button:hover { color: white; background: var(--action-hover); }
</style>
