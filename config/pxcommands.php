<?php

return [
    'panels' => [
        'admin' => [
            'styles' => [
                'cdns' => [
                    'bootstrap5',
                    'fontAwesome',
                    'boxIcon',
                    'jqConfirm',
                    'datatable5'
                ],
                'local' => [
                    'px',
                    'panel/admin'
                ],
                'conditional' => [

                ]
            ],
            'scripts' => [
                'cdns' => [
                    'jq',
                    'bootstrap5',
                    'popper',
                    'fontAwesome',
                    'boxIcon',
                    'jqConfirm',
                    'datatable5',
                    'dataTableSelectCheckbox',
                    'pdfmake',
                    'xlsx',
                    'dateTimePicker'
                ],
                'local' => [
                    'px',
                    'panel/admin'
                ],
                'conditional' => [
                    'login',
                    'dashboard',
                    'setup',
                    'reset',
                    'hrm'
                ]
            ]
        ],
        'site' => [
            'styles' => [
                'cdns' => [
                    'jqConfirm'
                ],
                'local' => [

                ],
                'conditional' => [

                ]
            ],
            'scripts' => [
                'cdns' => [
                    'jq',
                    'jqConfirm'
                ],
                'local' => [
                    'px',
                    'site',
                    'site/home/calls',
                    'site/plan/calls',
                    'site/money/calls',
                    'site/debts/calls',
                    'site/goals/calls',
                    'site/settings/calls'
                ],
                'conditional' => [
                    'settings',
                    'home',
                    'plan',
                    'money',
                    'debts',
                    'goals'
                ]
            ]
        ]
    ],
    'styles' => [
        'cdn' => [
            'bootstrap5' => '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" integrity="sha512-jnSuA4Ss2PkkikSOLtYs8BlYIeeIK1h99ty4YfvRPAlzr377vr3CXDb7sb7eEEBYjDtcYj+AjBH3FLv5uSJuXg==" crossorigin="anonymous" referrerpolicy="no-referrer" />',
            'boxIcon' => ' <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">',
            'fontAwesome' => '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />',
            'jqConfirm' => '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.css" integrity="sha512-0V10q+b1Iumz67sVDL8LPFZEEavo6H/nBSyghr7mm9JEQkOAm91HNoZQRvQdjennBb/oEuW+8oZHVpIKq+d25g==" crossorigin="anonymous" referrerpolicy="no-referrer" />',
            'datatable5' => '<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.10/css/jquery.dataTables.min.css">',
            'dataTableSelectCheckbox' => '<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/jquery-datatables-checkboxes@1.2.13/css/dataTables.checkboxes.css">',
            'dateTimePicker' => '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-datetimepicker/2.5.20/jquery.datetimepicker.css" integrity="sha512-bYPO5jmStZ9WI2602V2zaivdAnbAhtfzmxnEGh9RwtlI00I9s8ulGe4oBa5XxiC6tCITJH/QG70jswBhbLkxPw==" crossorigin="anonymous" referrerpolicy="no-referrer" />'
        ]
    ],
    'scripts' => [
        'cdn' => [
            'jq' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>',
            'bootstrap5' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js" integrity="sha512-7Pi/otdlbbCR+LnW+F7PwFcSDJOuUJB3OxtEHbg4vSMvzvJjde4Po1v4BR9Gdc9aXNUNFVUY+SK51wWT8WF0Gg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>',
            'popper' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/2.11.8/umd/popper.min.js" integrity="sha512-TPh2Oxlg1zp+kz3nFA0C5vVC6leG/6mm1z9+mA81MI5eaUVqasPLO8Cuk4gMF4gUfP5etR73rgU/8PNMsSesoQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>',
            'jqConfirm' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.js" integrity="sha512-zP5W8791v1A6FToy+viyoyUUyjCzx+4K8XZCKzW28AnCoepPNIXecxh9mvGuy3Rt78OzEsU+VCvcObwAMvBAww==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>',
            'datatable5' => '<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.10/js/jquery.dataTables.min.js"></script>',
            'dataTableSelectCheckbox' => '<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/jquery-datatables-checkboxes@1.2.13/js/dataTables.checkboxes.min.js"></script>',
            'pdfmake' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.12/pdfmake.min.js" integrity="sha512-axXaF5grZBaYl7qiM6OMHgsgVXdSLxqq0w7F4CQxuFyrcPmn0JfnqsOtYHUun80g6mRRdvJDrTCyL8LQqBOt/Q==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>',
            'xlsx' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.core.min.js" integrity="sha512-UhlYw//T419BPq/emC5xSZzkjjreRfN3426517rfsg/XIEC02ggQBb680V0VvP+zaDZ78zqse3rqnnI5EJ6rxA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>',
            'dateTimePicker' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-datetimepicker/2.5.20/jquery.datetimepicker.full.min.js" integrity="sha512-AIOTidJAcHBH2G/oZv9viEGXRqDNmfdPVPYOYKGy3fti0xIplnlgMHUGfuNRzC6FkzIo0iIxgFnr9RikFxK+sw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>'
        ]
    ],
    'language' => [
        'admin.main-nav' => 'admin/layout/main-nav',
        'admin.header' => 'admin/layout/header',
        'admin.footer-resource' => 'admin/layout/footer-resource',
        'admin.login' => 'admin/login/index',
        'admin.reset' => 'admin/reset/index',
        'admin.profile.setup' => 'admin/setup/index',
        'admin.user.update' => 'admin/setup/user/index',
        'admin.user.pass.update' => 'admin/setup/pass/index',
        'admin.user.nav' => 'admin/setup/navs/index',
        'admin.hrm.user' => 'admin/hrm/user/index',
        'admin.hrm.user.user-role' => 'admin/hrm/user/user-role/index',
        'admin.hrm.user.policy' => 'admin/hrm/user/policy/index',
        'admin.hrm.user.policy.modal.update-policy-item' => 'admin/hrm/user/policy/modal/update-policy-item/index',
        'admin.site.user' => 'admin/site/user/index',
        'site.layout' => 'site/layout/index',
        'site.settings.plan.form.update' => 'site/settings/plan/form/update/index',
        'site.settings.email.form.update' => 'site/settings/email/form/update/index',
        'site.settings.password.form.update' => 'site/settings/password/form/update/index',
        'site.settings.category.form.store' => 'site/settings/category/form/store/index',
        'site.settings.data.form.update' => 'site/settings/data/form/update/index',
        'site.home.setup.form.update' => 'site/home/setup/form/update/index',
        'site.plan.task.form.store' => 'site/plan/task/form/store/index',
        'site.plan.review.form.update' => 'site/plan/review/form/update/index',
        'site.money.entry.form.store' => 'site/money/entry/form/store/index',
        'site.money.income.form.store' => 'site/money/income/form/store/index',
        'site.money.account.form.store' => 'site/money/account/form/store/index',
        'site.money.transfer.form.store' => 'site/money/transfer/form/store/index',
        'site.money.payment.form.store' => 'site/money/payment/form/store/index',
        'site.debts.loan.form.store' => 'site/debts/loan/form/store/index',
        'site.debts.record.form.store' => 'site/debts/record/form/store/index',
        'site.debts.lent.form.store' => 'site/debts/lent/form/store/index',
        'site.debts.simulator.form.update' => 'site/debts/simulator/form/update/index',
        'site.goals.study.form.store' => 'site/goals/study/form/store/index',
        'site.goals.language.form.store' => 'site/goals/language/form/store/index',
        'site.goals.stage.form.store' => 'site/goals/stage/form/store/index',
        'site.goals.lang-task.form.store' => 'site/goals/lang-task/form/store/index',
        'site.goals.job.form.store' => 'site/goals/job/form/store/index'
    ]
];
