(function () {
    'use strict';

    var CONFIRMATIONS = {
        'return': 'Return this report to the complainant? The filing status becomes Returned.',
        'correct_activity': 'Void this activity and record its replacement? The voided entry stays as history.'
    };

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        var actionInput = form.querySelector('input[name="action"]');
        var action = actionInput ? actionInput.value : '';
        var message = CONFIRMATIONS[action];

        if (message && !window.confirm(message)) {
            event.preventDefault();
            return;
        }

        var button = form.querySelector('button[type="submit"]');
        if (button) {
            window.setTimeout(function () {
                button.disabled = true;
                button.textContent = 'Working…';
            }, 0);
        }
    });
})();
