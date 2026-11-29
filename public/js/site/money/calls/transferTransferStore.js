/**
 * Money → Balances (Money page): move money between accounts, delete a transfer.
 * The forms are drawn by <x-site::form call="money.transfer.<action>"> and found by their class (frm-money-transfer-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { amount: { required: true, min: 0.01 } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-money-transfer-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/money/transfer/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
