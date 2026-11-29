/**
 * Goals → Plan → Month review (Goals page): save the month's note and mood.
 * The forms are drawn by <x-site::form call="plan.review.<action>"> and found by their class (frm-plan-review-<action>);
 * a page can show one form many times (a button on every row), so each copy is wired up by its own id.
 * Besides the rules below, jquery-validation checks each field's own required / min / max / maxlength.
 */
$(document).ready(function () {
    /** Client rules for each action's form. */
    const forms = {
        update: { note: { maxlength: 4000 } },
    };
    $.each(forms, function (action, rules) {
        $('form.frm-plan-review-' + action).each(function () {
            PX?.ajaxRequest({
                element: String($(this).attr('id')),
                validation: true,
                script: 'site/plan/review/' + action,
                rules,
                showInflate: false, // the reloaded page shows the message as a toast
                afterSuccess: { type: 'inflate_redirect_response_data' },
            });
        });
    });
});
