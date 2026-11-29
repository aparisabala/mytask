/**
 * Debts → records (Debts page): "Record payments" for all debts, a record on one debt, delete a record.
 * The forms are drawn by <x-site::form call="debts.record.<action>"> and found by their class (frm-debts-record-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { amount: { required: true, min: 0.01 } },
        sheet: { d: { required: true } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-debts-record-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/debts/record/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
