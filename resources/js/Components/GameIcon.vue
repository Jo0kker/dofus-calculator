<script setup>
defineProps({ symbol: { type: String, required: true } });
</script>

<template>
    <svg viewBox="0 0 20 20" fill="none" shape-rendering="crispEdges" aria-hidden="true" focusable="false">
        <g v-if="symbol === 'home'">
            <path fill="#171526" d="M8 1h4v2h2v1h1V2h3v7h2v3h-2v7H2v-7H0V9h2V7h2V5h2V3h2z"/>
            <path fill="#ffb356" d="M16 3h1v5h-1zM4 10h12v8H4z"/>
            <path fill="#fff1bc" d="M4 11h10v6H4zM7 8h6v4H7zM9 6h2v2H9z"/>
            <path fill="#a93849" d="M1 10h2V8h2V6h2V4h2V2h2v2h2v2h2v2h2v2h2v1h-3v-1h-2V8h-2V6H8v2H6v2H4v1H1z"/>
            <path fill="#ff7751" d="M2 9h1V8h2V6h2V4h2V2h2v2h2v2h2v1h-3V5H8v2H6v2H4v1H2z"/>
            <path fill="#82434a" d="M8 12h1v-1h2v1h1v6H8zM4 12h2v3H4zM14 12h2v3h-2z"/>
            <path fill="#7ce7f1" d="M4 12h2v2H4zM14 12h2v2h-2z"/>
            <path fill="#ffd66b" d="M10 15h1v1h-1z"/>
        </g>
        <g v-else-if="symbol === 'bag'">
            <path fill="#171526" d="M7 1h6v2h3v2h2v6h1v6h-2v2H3v-2H1v-6h1V5h2V3h3z"/>
            <path fill="#d26a32" d="M8 2h4v2H8zM2 12h16v4H2zM4 6h12v12H4z"/>
            <path fill="#824056" d="M4 9h12v8H4zM3 13h1v4H3zM16 13h1v4h-1z"/>
            <path fill="#ffa842" d="M3 6h2V4h10v2h2v3h-2v1H5V9H3zM6 13h8v4H6z"/>
            <path fill="#ffdb74" d="M5 5h7v1H5zM4 6h1v2H4zM6 13h8v1H6z"/>
            <path fill="#68394a" d="M5 7h2v5H5zM13 7h2v5h-2zM8 8h4v4H8z"/>
            <path fill="#fff8b6" d="M9 9h2v2H9zM5 9h2v1H5zM13 9h2v1h-2z"/>
        </g>
        <g v-else-if="symbol === 'profit'">
            <path fill="#171526" d="M1 10h4V8h4V6H6V4H4V2h8v2h2v7h-2v2h-2v2H8v2H1z"/>
            <path fill="#51cc95" d="M2 11h3V9h3V7h2V5H8V3h5v7h-2V8H9v2H7v2H5v2H2z"/>
            <path fill="#b9ff91" d="M2 11h3V9h3V7h2V5h1v3H9v2H6v1H5v1H2zM8 3h5v1H8z"/>
            <path fill="#171526" d="M12 9h6v1h1v8h-1v1H6v-1H5v-6h1v-1h5v-1h1z"/>
            <path fill="#bf662d" d="M12 10h6v8H6v-6h6z"/>
            <path fill="#ffbf35" d="M12 10h6v2h-6zM12 13h6v1h-6zM12 15h6v1h-6zM12 17h6v1h-6zM6 12h5v2H6zM6 15h5v1H6zM6 17h5v1H6z"/>
            <path fill="#fff1a4" d="M12 10h4v1h-4zM6 12h3v1H6zM7 15h1v3H7zM13 13h1v5h-1z"/>
        </g>
        <g v-else-if="symbol === 'favorite'">
            <path fill="#171526" d="M8 2h4v2h1v3h6v4h-2v2h-2v2h1v4h-4v-1h-1v-1H9v1H8v1H4v-4h1v-2H3v-2H1V7h6V4h1z"/>
            <path fill="#f69736" d="M9 3h2v2h1v3h6v2h-2v2h-2v4h1v2h-2v-1h-2v-1H9v1H7v1H5v-2h1v-4H4v-2H2V8h6V5h1z"/>
            <path fill="#ffd755" d="M9 3h2v2h1v3h6v1h-2v2h-3v4h-2v-1H9v1H7v1H6v-4H4v-2H2V8h6V5h1z"/>
            <path fill="#fffcc4" d="M9 5h1v3H9v1H4V8h4V6h1zM6 10h2v1H6z"/>
        </g>
        <g v-else-if="symbol === 'user'">
            <path fill="#171526" d="M6 2h8v1h2v3h1v6h-2v2h2v2h2v3H1v-3h2v-2h2v-2H3V6h1V3h2z"/>
            <path fill="#f79d73" d="M6 5h8v4h2v2h-2v2h-2v2H8v-2H6v-2H4V9h2z"/>
            <path fill="#ffdeb4" d="M6 6h7v5h-1v2H7v-2H6z"/>
            <path fill="#412437" d="M7 8h1v3H7zM12 8h1v3h-1z"/>
            <path fill="#9562c4" d="M4 6h1V4h2V3h6v1h2v2h1v3h-2V7h-3V6H9v1H6v2H4zM2 17h2v-2h3v1h6v-1h3v2h2v1H2z"/>
            <path fill="#efb6fe" d="M6 5h1V4h4v1H8v1H6zM4 16h3v1H4zM13 16h3v1h-3z"/>
        </g>
        <g v-else-if="symbol === 'key'">
            <path fill="#181526" d="M11 1h6v2h2v7h-2v2h-6v2H9v2H7v2H5v1H1v-5h2v-2h2v-2h2V8h1V4h1V2h2z"/>
            <path fill="#cc6d2c" d="M11 3h6v1h1v5h-2v2h-6v2H8v2H6v2H4v1H2v-3h2v-2h2v-2h2V9h2V4h1z"/>
            <path fill="#ffd04a" d="M11 2h5v2h2v4h-2v2h-6v2H8v2H6v2H4v1H2v-2h2v-2h2v-2h2V9h1V5h1V4h1z"/>
            <path fill="#fff5bf" d="M11 3h4v1h-3v1h-1v2h-1V4h1zM4 13h2v1H4z"/>
            <path fill="#482c45" d="M13 5h3v3h-3z"/>
        </g>
        <g v-else-if="symbol === 'watch'">
            <path fill="#171526" d="M9 1h3v2h2v2h2v7h2v2h1v2h-6v2h-2v1H9v-1H7v-2H1v-2h1v-2h2V5h2V3h3z"/>
            <path fill="#b8414c" d="M9 2h2v2h3v2h1v6h2v3H3v-2h2V6h2V4h2zM8 16h4v1H8z"/>
            <path fill="#ff8758" d="M9 3h2v1h2v2h1v6h-2v1H5V6h2V4h2zM3 13h14v1H3z"/>
            <path fill="#ffe59e" d="M7 5h3v1H8v2H7v3H6V7h1zM4 13h4v1H4zM9 16h2v1H9z"/>
            <path fill="#fbfcce" d="M2 3h1v1H2zM1 5h1v3H1zM17 3h1v1h-1zM18 5h1v3h-1z"/>
        </g>
        <g v-else-if="symbol === 'calculator'">
            <path fill="#171526" d="M4 1h12v1h1v16h-1v1H4v-1H3V2h1z"/>
            <path fill="#707cba" d="M4 2h12v16H4z"/>
            <path fill="#a2abe3" d="M4 2h11v14H4z"/>
            <path fill="#272646" d="M5 3h10v5H5zM5 10h2v2H5zM9 10h2v2H9zM5 14h2v2H5zM9 14h2v2H9z"/>
            <path fill="#79eccf" d="M6 4h8v3H6z"/>
            <path fill="#ffcd55" d="M13 10h2v6h-2z"/>
            <path fill="#e0f9f8" d="M6 4h3v1H8v1H6zM5 9h2v1H5zM9 9h2v1H9zM5 13h2v1H5zM9 13h2v1H9z"/>
        </g>
        <g v-else-if="symbol === 'desktop'">
            <path fill="#171526" d="M2 3h16v1h1v12h-2v1h-5v1h2v1H6v-1h2v-1H3v-1H1V4h1z"/>
            <path fill="#91a2d0" d="M2 4h16v11h-2v1H4v-1H2z"/>
            <path fill="#5a72c1" d="M3 5h14v9H3z"/>
            <path fill="#91e4ff" d="M4 5h12v8H4z"/>
            <path fill="#fff5ed" d="M5 6h5v1H8v1H7v1H5zM13 10h2v2h-2z"/>
        </g>
        <g v-else-if="symbol === 'planet'">
            <path fill="#171526" d="M6 2h8v2h2v2h2v8h-2v2h-2v2H6v-2H4v-2H2V6h2V4h2z"/>
            <path fill="#4a8fdb" d="M6 3h8v2h2v2h1v6h-1v1h-2v2h-1v1H7v-1H6v-2H4v-1H3V7h1V5h2z"/>
            <path fill="#76db91" d="M7 3h6v2h-3v2H7v2H5V7H4v2H3V7h1V5h3zM4 11h3V9h3v2h2v2h-2v3H8v-2H6v-1H4zM14 7h3v5h-2v-2h-2V8h1z"/>
            <path fill="#ebffae" d="M7 3h4v1H7zM5 5h2v2H5z"/>
        </g>
    </svg>
</template>
