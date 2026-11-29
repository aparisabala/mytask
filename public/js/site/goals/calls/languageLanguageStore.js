/**
 * Goals → Learn (Goals page): add something to learn, change it, delete it.
 * The forms are drawn by <x-site::form call="goals.language.<action>"> and found by their class (frm-goals-language-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { name: { maxlength: 60 }, daily_min: { required: true, min: 5, max: 600 } },
        update: { name: { required: true, maxlength: 60 }, months: { required: true, min: 1, max: 36 } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-goals-language-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/goals/language/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
