/**
 * Goals → Learn → Learning curve (Goals page): add, change or remove a stage.
 * The forms are drawn by <x-site::form call="goals.stage.<action>"> and found by their class (frm-goals-stage-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { name: { required: true, maxlength: 60 } },
        update: { name: { required: true, maxlength: 60 } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-goals-stage-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/goals/stage/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
