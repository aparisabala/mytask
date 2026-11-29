/**
 * Settings → Plan form (#frmSettingPlanUpdate on the Settings page): client checks, then saves through PX.
 * The page reloads afterwards, because the plan start and exchange rate change figures all over it.
 */
$(document).ready(function () {
    if ($('#frmSettingPlanUpdate').length > 0) {
        const rules = {
            start: { required: true },
            buffer_share: { required: true, number: true, min: 0, max: 100 },
            allowance_share: { required: true, number: true, min: 0, max: 100 },
            allowance_threshold: { required: true, number: true, min: 0 },
            usd_rate: { required: true, number: true, min: 1, max: 1000 },
        };
        PX?.ajaxRequest({
            element: 'frmSettingPlanUpdate',
            validation: true,
            script: 'site/settings/plan/update',
            rules,
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    }
});
