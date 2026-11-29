/**
 * Settings → Account: change password form (#frmUserPasswordUpdate on the Settings page).
 * The minimum length comes from the field's own minlength (config site.password_min).
 */
$(document).ready(function () {
    if ($('#frmUserPasswordUpdate').length > 0) {
        const min = Number($('#pn').attr('minlength') ?? 0);
        const rules = {
            current: { required: true },
            new: { required: true, minlength: min, maxlength: 200 },
            new2: { required: true, equalTo: '#pn' },
        };
        PX?.ajaxRequest({
            element: 'frmUserPasswordUpdate',
            validation: true,
            script: 'site/settings/password/update',
            rules,
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    }
});
