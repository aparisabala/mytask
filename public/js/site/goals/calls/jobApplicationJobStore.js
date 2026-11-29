/**
 * Goals → Applications (Goals page): add an application, change its status, delete it.
 * The forms are drawn by <x-site::form call="goals.job.<action>"> and found by their class (frm-goals-job-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { company: { required: true, maxlength: 120 } },
        status: {},
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-goals-job-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/goals/job/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
