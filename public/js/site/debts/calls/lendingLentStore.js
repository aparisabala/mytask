/**
 * Debts → Money you lent (Debts page): add, got it back, change the return date, remove.
 * The forms are drawn by <x-site::form call="debts.lent.<action>"> and found by their class (frm-debts-lent-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { borrower: { required: true, maxlength: 100 }, amount: { required: true, min: 0.01 } },
        returned: { amount: { required: true, min: 0.01 } },
        due: { due: { required: true } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-debts-lent-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/debts/lent/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
