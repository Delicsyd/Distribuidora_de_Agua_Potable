import 'bootstrap';

document.querySelectorAll('[data-product-image]').forEach((image) => {
    const showFallback = () => {
        const media = image.closest('[data-product-media]');
        const failedElement = image.closest('[data-product-image-link]') ?? image;

        failedElement.remove();
        media.querySelector('[data-product-image-fallback]').classList.remove('d-none');
    };

    if (image.complete && image.naturalWidth === 0) {
        showFallback();
    } else {
        image.addEventListener('error', showFallback, { once: true });
    }
});
