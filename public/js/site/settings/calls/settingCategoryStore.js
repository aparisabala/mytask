/**
 * Settings → Income & cost types (Settings page): the "+ Add type" form of each list (.frm-category-store)
 * and the "Remove" form of each of your own types (.frm-category-delete). There are several of each on the
 * page, and PX works on one form id at a time, so each form is wired up by its own id.
 */
$(document).ready(function () {
    $('form.frm-category-store').each(function () {
        PX?.ajaxRequest({
            element: $(this).attr('id'),
            validation: true,
            script: 'site/settings/category/store',
            rules: {
                name: { required: true, maxlength: 60 },
            },
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    });

    $('form.frm-category-delete').each(function () {
        PX?.ajaxRequest({
            element: $(this).attr('id'),
            validation: true,
            script: 'site/settings/category/delete',
            rules: {},
            showInflate: false, // the reloaded page shows the message as a toast
            afterSuccess: { type: 'inflate_redirect_response_data' },
        });
    });
});
