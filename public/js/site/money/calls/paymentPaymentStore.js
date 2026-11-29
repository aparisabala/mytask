/**
 * Money → Payments due (Money page): add a payment date, mark one paid (or undo), remove one.
 * The forms are drawn by <x-site::form call="money.payment.<action>"> and found by their class (frm-money-payment-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { title: { required: true, maxlength: 100 }, remind_days: { required: true, min: 0, max: 60 } },
        paid: {},
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-money-payment-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/money/payment/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
