/**
 * Debts (Debts page): add a debt, change its details, delete it.
 * The forms are drawn by <x-site::form call="debts.loan.<action>"> and found by their class (frm-debts-loan-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { lender: { required: true, maxlength: 100 }, principal: { required: true, min: 0 }, rate: { required: true, min: 0, max: 100 } },
        update: { lender: { required: true, maxlength: 100 }, rate: { required: true, min: 0, max: 100 } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-debts-loan-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/debts/loan/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
