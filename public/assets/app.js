(function () {
    'use strict';

    var CONFIRMATIONS = {
        'return': 'Return this report to the complainant? The filing status becomes Returned.',
        'correct_activity': 'Void this activity and record its replacement? The voided entry stays as history.'
    };

    function syncExplanationMarker() {
        var reason = document.getElementById('reason');
        var marker = document.getElementById('explanation-required');
        if (!reason || !marker) {
            return;
        }
        marker.hidden = reason.value !== 'other';
    }

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (target instanceof HTMLSelectElement && target.id === 'reason') {
            syncExplanationMarker();
        }
    });

    syncExplanationMarker();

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
