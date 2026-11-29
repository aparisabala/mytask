/**
 * Settings → Email reminders (Settings page): the reminder form (#frmSettingEmailUpdate), and the
 * "Send test email" (#frmSettingEmailTest) and "Send due reminders now" (#frmSettingEmailSend) buttons.
 * All three save through PX and reload the page to show the result.
 */
$(document).ready(function () {
    if ($('#frmSettingEmailUpdate').length > 0) {
        const rules = {
            remind_to: { email: true, maxlength: 190 },
        };
        PX?.ajaxRequest({
            element: 'frmSettingEmailUpdate',
            validation: true,
            script: 'site/settings/email/update',
            rules,
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    }

    if ($('#frmSettingEmailTest').length > 0) {
        PX?.ajaxRequest({
            element: 'frmSettingEmailTest',
            validation: true,
            script: 'site/settings/email/test',
            rules: {},
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    }

    if ($('#frmSettingEmailSend').length > 0) {
        PX?.ajaxRequest({
            element: 'frmSettingEmailSend',
            validation: true,
            script: 'site/settings/email/send-reminders',
            rules: {},
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    }
});
