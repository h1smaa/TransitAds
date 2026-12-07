const menu = document.querySelector('[data-menu]');
menu?.addEventListener('click', () => {
    const open = document.body.classList.toggle('menu-open');
    menu.setAttribute('aria-expanded', String(open));
});
document.querySelectorAll('[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
const file = document.querySelector('[data-preview]');
const preview = document.querySelector('[data-preview-image]');
let objectUrl;
file?.addEventListener('change', () => {
    if (objectUrl) URL.revokeObjectURL(objectUrl);
    const image = file.files[0];
    if (image) {
        objectUrl = URL.createObjectURL(image);
        preview.src = objectUrl;
        preview.hidden = false;
    } else if (preview.dataset.original) {
        preview.src = preview.dataset.original;
    } else {
        preview.hidden = true;
        preview.removeAttribute('src');
    }
});
if (preview) preview.dataset.original = preview.getAttribute('src') || '';
const transport = document.querySelector('[data-transport]');
function filterScreens() {
    document.querySelectorAll('[data-screen-type]').forEach(label => {
        const show = transport.value === 'all' || transport.value === label.dataset.screenType;
        label.hidden = !show;
        label.querySelector('input').disabled = !show;
    });
}
if (transport) {
    transport.addEventListener('change', filterScreens);
    filterScreens();
}