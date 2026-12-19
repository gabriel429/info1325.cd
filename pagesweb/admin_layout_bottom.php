    </main><!-- /.admin-content -->
</div><!-- /.admin-main -->

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<style>
.swal2-popup { font-family: inherit; border-radius: 14px; }
.swal2-title { font-family: 'Poppins', sans-serif; color: #0f2742; font-size: 1.35rem; }
.swal2-html-container { color: #5a6575; font-size: .95rem; }
.swal2-actions .swal2-styled { border-radius: 8px; font-weight: 600; padding: .55rem 1.2rem; }
</style>
<script>
/*
 * Confirmations de l'administration (SweetAlert2, repli sur confirm() natif).
 * Sur un <form> : confirmation avant l'envoi. Sur un bouton « reset » : avant la remise à zéro.
 *   data-confirm="Titre"  data-confirm-text="Détail"  data-confirm-button="Libellé"
 *   data-confirm-variant="danger|primary" (danger par défaut)
 */
(function () {
    function ask(el) {
        var d = el.dataset;
        var title = d.confirm || 'Confirmer cette action ?';
        var text = d.confirmText || '';
        if (typeof Swal === 'undefined') {
            return Promise.resolve(window.confirm(text ? title + '\n' + text : title));
        }
        var danger = (d.confirmVariant || 'danger') === 'danger';
        return Swal.fire({
            title: title,
            text: text,
            icon: danger ? 'warning' : 'question',
            showCancelButton: true,
            focusCancel: danger,
            confirmButtonText: d.confirmButton || (danger ? 'Oui, supprimer' : 'Confirmer'),
            cancelButtonText: 'Annuler',
            confirmButtonColor: danger ? '#c82333' : '#164e87',
            cancelButtonColor: '#6c757d'
        }).then(function (r) { return r.isConfirmed; });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form[data-confirm]')) return;
        if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
        // Bloque l'envoi et les autres écouteurs (indicateurs de chargement…) tant que l'utilisateur n'a pas confirmé
        e.preventDefault();
        e.stopPropagation();
        var submitter = e.submitter || null;
        ask(form).then(function (ok) {
            if (!ok) return;
            form.dataset.confirmed = '1';
            if (form.requestSubmit) { form.requestSubmit(submitter); } else { form.submit(); }
        });
    }, true);

    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('button[type="reset"][data-confirm]');
        if (!btn || !btn.form) return;
        e.preventDefault();
        ask(btn).then(function (ok) { if (ok) btn.form.reset(); });
    }, true);
})();
</script>
</body>
</html>
