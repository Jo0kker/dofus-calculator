<template>
    <svg viewBox="0 0 180 72" fill="none" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="sunshine" x1="0" x2="0" y1="0" y2="100%">
                <stop offset="0" stop-color="#fffdd5" />
                <stop offset=".18" stop-color="#fffdd5" />
                <stop offset=".18" stop-color="#ffe76c" />
                <stop offset=".58" stop-color="#ffe76c" />
                <stop offset=".58" stop-color="#ffc243" />
                <stop offset=".91" stop-color="#ffc243" />
                <stop offset=".91" stop-color="#ef8e2c" />
            </linearGradient>
            <!-- Lettrage dessiné sur une grille de 3 unités. -->
            <g id="letters" fill-rule="evenodd">
                <path d="M18 7h21v3h6v6h3v18h-3v6h-6v3H18V13h-3V7zm12 9v18h6v-3h3V19h-3v-3z" />
                <path d="M57 7h15v3h6v6h3v18h-3v6h-6v3H57v-3h-6V10h6zm6 9v18h6V16z" />
                <path d="M84 7h27v9H96v6h12v9H96v12H84z" />
                <path d="M114 7h12v27h6V7h9v30h-3v3h-3v3h-15v-3h-3v-3h-3z" />
                <path d="M150 7h21v9h-15v6h9v3h6v15h-6v3h-21v-9h15v-3h-9v-3h-6V13h3v-3h3z" />
            </g>
            <g id="wing">
                <path fill="#17172d" d="M1 32h10v3h6v3h5v4h8v18H18v-4h-6v-5H8v-5H4v-7H1z" />
                <path fill="#fffbdc" d="M4 35h6v3h6v3h6v3h4v9h-9v-3h-6v-5H8v-6H4z" />
                <path fill="#97bce1" d="M6 38h4v4h6v3h5v5h-4v-3h-6v-3H9v-3H6zM14 50h6v3h5v4h-6v-3h-5z" />
            </g>
        </defs>
        <use href="#wing" />
        <use href="#wing" transform="translate(180 0) scale(-1 1)" />
        <g transform="translate(-2 0)">
            <use href="#letters" y="5" stroke="#18162c" fill="#18162c" stroke-width="6" />
            <use href="#letters" stroke="#18162c" fill="#18162c" stroke-width="6" />
            <use href="#letters" y="4" fill="#a3472d" />
            <use href="#letters" y="2" fill="#f47e2a" />
            <use href="#letters" fill="url(#sunshine)" />
        </g>
        <path fill="#18162c" d="M20 46h140v15h-4v4h-14v2H38v-2H24v-4h-4z" />
        <path fill="#49436d" d="M26 61h128v2H26z" />
        <path d="M28 52h2v2h2v2h-2v2h-2v-2h-2v-2h2zM150 52h2v2h2v2h-2v2h-2v-2h-2v-2h2z" fill="#ffb93f"/>
        <g transform="translate(38 48) scale(1.75)" fill="#fffceb" fill-rule="evenodd">
            <path d="M1 0h4v2H2v3h3v2H1V6H0V1h1z" />
            <path d="M7 0h3v1h1v6H9V5H8v2H6V1h1zm1 2v2h1V2z" />
            <path d="M12 0h2v5h3v2h-5z" />
            <path d="M19 0h4v2h-3v3h3v2h-4V6h-1V1h1z" />
            <path d="M24 0h2v5h1V0h2v6h-1v1h-3V6h-1z" />
            <path d="M30 0h2v5h3v2h-5z" />
            <path d="M37 0h3v1h1v6h-2V5h-1v2h-2V1h1zm1 2v2h1V2z" />
            <path d="M42 0h5v2h-1.5v5h-2V2H42z" />
            <path d="M49 0h3v1h1v5h-1v1h-3V6h-1V1h1zm1 2v3h1V2z" />
            <path d="M54 0h4v1h1v3h-1v1h1v2h-2V5h-1v2h-2zm2 2v1h1V2z" />
        </g>
    </svg>
</template>
