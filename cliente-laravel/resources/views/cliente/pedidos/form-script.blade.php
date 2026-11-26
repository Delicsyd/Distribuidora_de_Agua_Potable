@push('scripts')
<script>
    document.querySelectorAll('[data-order-submit]').forEach((form) => {
        const button = form.querySelector('button');
        const label = button.textContent;
        form.addEventListener('submit', (event) => {
            if (button.disabled || (form.dataset.confirm && !window.confirm(form.dataset.confirm))) {
                event.preventDefault();
                return;
            }

            button.disabled = true;
            button.textContent = button.dataset.pendingLabel;
        });
        window.addEventListener('pageshow', () => {
            button.disabled = false;
            button.textContent = label;
        });
    });
</script>
@endpush
