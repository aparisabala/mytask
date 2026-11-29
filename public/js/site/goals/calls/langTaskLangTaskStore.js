/**
 * Goals → Learn → tasks (Goals page): add a task to a month (or the whole stage), change, tick or delete it.
 * The forms are drawn by <x-site::form call="goals.lang-task.<action>"> and found by their class (frm-goals-lang-task-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { text: { required: true, maxlength: 300 } },
        update: { text: { required: true, maxlength: 300 } },
        toggle: {},
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-goals-lang-task-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/goals/lang-task/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
