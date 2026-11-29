/**
 * Home → Get started checklist (Home page): "Hide this checklist" and "None" next to "Add what you owe".
 * The forms are drawn by <x-site::form call="home.setup.<action>"> and found by their class (frm-home-setup-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        update: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-home-setup-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/home/setup/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
