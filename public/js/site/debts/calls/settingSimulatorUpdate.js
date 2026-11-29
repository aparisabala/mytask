/**
 * Debts → Simulator (Debts page): save the assumptions.
 * The forms are drawn by <x-site::form call="debts.simulator.<action>"> and found by their class (frm-debts-simulator-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        update: { family: { required: true, min: 0 }, personal: { required: true, min: 0 }, rate2: { required: true, min: 0, max: 100 } },
    };
    $.each(forms, function (action, rules) {
        $('form.frm-debts-simulator-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/debts/simulator/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
