import { BookOpen, Calculator, ChartNoAxesCombined, Coins, KeyRound, Star } from '@lucide/vue';
import CalculatorDeskApp from './Apps/CalculatorDeskApp.vue';
import PriceWatchDeskApp from './Apps/PriceWatchDeskApp.vue';

export const desktopAppComponents = {
    calculator: CalculatorDeskApp,
    priceWatch: PriceWatchDeskApp,
};

// Les fiches, le catalogue et les favoris utilisent les mêmes pages que le site.
export const desktopAppRegistry = [
    { id: 'itemSearch', sprite: 'bag', title: 'Catalogue', icon: BookOpen, url: '/items', width: 1040, height: 700,
        description: 'Chercher un objet et préparer sa liste de ressources.' },
    { id: 'favorites', sprite: 'favorite', title: 'Mes favoris', icon: Star, url: '/favorites', width: 980, height: 660,
        description: 'Comparer le coût des objets enregistrés.' },
    { id: 'profitability', sprite: 'profit', title: 'Rentabilité', icon: Coins, url: '/calculator', width: 1020, height: 680,
        description: 'Trouver les crafts les plus rentables par métier.' },
    { id: 'priceWatch', sprite: 'watch', title: 'Suivi des prix', icon: ChartNoAxesCombined, component: 'priceWatch', width: 720, height: 560,
        description: 'Vérifier si les prix atteignent vos objectifs d’achat.' },
    { id: 'calculator', sprite: 'calculator', title: 'Calculette', icon: Calculator, component: 'calculator', width: 420, height: 550,
        description: 'Calculer ses dépenses et sa marge en kamas.' },
    { id: 'apiTokens', sprite: 'key', title: 'Clés API', icon: KeyRound, url: '/api-tokens', width: 830, height: 640,
        description: 'Gérer les accès de vos applications.' },
];
