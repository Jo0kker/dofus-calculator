export default function pageTitle(title) {
    const brand = 'Dofus Calculator';
    return title && title !== brand ? `${title} · ${brand}` : brand;
}
