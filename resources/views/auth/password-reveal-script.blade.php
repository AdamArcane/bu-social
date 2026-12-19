{{-- Show/hide for password fields. Without script the field simply stays hidden. --}}
<script>
    document.querySelectorAll('[data-reveal]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (! input) return;
        button.hidden = false;
        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', showing ? 'false' : 'true');
            button.textContent = showing ? button.dataset.show : button.dataset.hide;
        });
    });
</script>
