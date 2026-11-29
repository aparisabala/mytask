/**
 * Settings → Your data → Reset: "Clear all tasks" (#frmTaskDataUpdate on the Settings page). It can't be
 * undone, so PX asks for confirmation first.
 */
$(document).ready(function () {
    if ($('#frmTaskDataUpdate').length > 0) {
        PX?.ajaxRequest({
            element: 'frmTaskDataUpdate',
            validation: true,
            script: 'site/settings/data/update',
            rules: {},
            confirm: true,
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    }
});
