</main>
<footer style="max-width: 1200px; margin: 40px auto 24px; padding: 16px 20px 0; border-top: 1px solid #2f1452; color: #cbbde6; font-size: 0.88rem; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <span>Flasher – Cocktailpulver &amp; Zubehör (Modul 290)</span>
    <span>Kein echter Webshop, keine Bezahlung · Alkohol ab 18 Jahren</span>
</footer>
<script>
    document.querySelectorAll('form[data-validate="true"]').forEach(function(form) {
        form.addEventListener('submit', function(event) {
            let valid = true;
            form.querySelectorAll('[data-required="true"]').forEach(function(field) {
                if (field.value.trim() === '') {
                    valid = false;
                }
            });
            form.querySelectorAll('[data-number="true"]').forEach(function(numField) {
                const val = parseFloat(numField.value.replace(',', '.'));
                if (numField.value.trim() === '' || Number.isNaN(val) || val < 0) {
                    valid = false;
                }
            });
            if (!valid) {
                event.preventDefault();
                alert('Bitte alle Pflichtfelder ausfüllen und gültige Zahlenwerte eingeben.');
            }
        });
    });
</script>
</body>

</html>