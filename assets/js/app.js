document.addEventListener('DOMContentLoaded', function () {
    var dismissButton = document.querySelector('[data-dismiss-flash]');
    if (dismissButton) {
        dismissButton.addEventListener('click', function () {
            var flash = document.querySelector('[data-flash]');
            if (flash) {
                flash.remove();
            }
        });
    }

    var pensionSelect = document.querySelector('[data-pension-classification]');
    var halfPensionalPanel = document.querySelector('[data-half-pensional-panel]');

    function syncPensionalPanel() {
        if (!pensionSelect || !halfPensionalPanel) {
            return;
        }

        if (pensionSelect.value === 'HALF_PENSIONABLE') {
            halfPensionalPanel.classList.remove('hidden');
        } else {
            halfPensionalPanel.classList.add('hidden');
        }
    }

    if (pensionSelect) {
        pensionSelect.addEventListener('change', syncPensionalPanel);
        syncPensionalPanel();
    }
});
