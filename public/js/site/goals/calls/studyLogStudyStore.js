/**
 * Goals → Learn → study log (Goals page): log study time, delete an entry.
 * The forms are drawn by <x-site::form call="goals.study.<action>"> and found by their class (frm-goals-study-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        store: { minutes: { required: true, min: 1, max: 1440 } },
        delete: {},
    };
    $.each(forms, function (action, rules) {
        $('form.frm-goals-study-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/goals/study/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
