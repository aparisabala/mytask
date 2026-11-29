/**
 * Income and costs (Home, Money): the "Add income or cost" form and each entry's Delete button.
 * The forms are drawn by <x-site::form call="money.entry.<action>"> and found by their class (frm-money-entry-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { d: { required: true }, amount: { required: true, min: 0.01 }, new_cat: { maxlength: 60 } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-money-entry-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/money/entry/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
