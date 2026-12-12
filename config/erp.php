<?php

/*
|--------------------------------------------------------------------------
| Garments ERP core configuration
|--------------------------------------------------------------------------
| Modules, permissions, default roles, menu and the list of bundled fonts.
| Business rules (leave days, OT formula, bonus rules ...) live in the
| `settings` table so admins can edit them from the UI.
*/

return [

    'version' => '1.0.0',

    // module key => actions available for the permission matrix
    'modules' => [
        'dashboard'     => ['view'],
        'organogram'    => ['view', 'create', 'edit', 'delete'],
        'employees'     => ['view', 'create', 'edit', 'delete', 'export'],
        'recruitment'   => ['view', 'create', 'edit', 'delete'],
        'hr_actions'    => ['view', 'create', 'edit', 'delete', 'approve'],
        'leave'         => ['view', 'create', 'edit', 'delete', 'approve'],
        'separation'    => ['view', 'create', 'edit', 'delete', 'approve'],
        'attendance'    => ['view', 'create', 'edit', 'delete', 'approve'],
        'shifts'        => ['view', 'create', 'edit', 'delete'],
        'wage_grades'   => ['view', 'create', 'edit', 'delete'],
        'payroll'       => ['view', 'create', 'edit', 'delete', 'approve', 'lock'],
        'merchandising' => ['view', 'create', 'edit', 'delete', 'approve'],
        'procurement'   => ['view', 'create', 'edit', 'delete', 'approve'],
        'inventory'     => ['view', 'create', 'edit', 'delete'],
        'production'    => ['view', 'create', 'edit', 'delete'],
        'qc'            => ['view', 'create', 'edit', 'delete'],
        'commercial'    => ['view', 'create', 'edit', 'delete'],
        'accounts'      => ['view', 'create', 'edit', 'delete', 'approve'],
        'compliance'    => ['view', 'create', 'edit', 'delete'],
        'reports'       => ['view', 'export'],
        'users'         => ['view', 'create', 'edit', 'delete'],
        'settings'      => ['view', 'edit'],
        'audit'         => ['view'],
        'system'        => ['view', 'run'],
        'self_service'  => ['view'],
    ],

    // default roles created by the installer: slug => [name, permission patterns]
    'roles' => [
        'super-admin'        => ['Super Admin', ['*']],
        'company-admin'      => ['Company Admin', ['*', '!system.run']],
        'hr-manager'         => ['HR Manager', ['dashboard.*', 'organogram.*', 'employees.*', 'recruitment.*', 'hr_actions.*', 'leave.*', 'separation.*', 'attendance.*', 'shifts.*', 'wage_grades.view', 'payroll.view', 'reports.*', 'compliance.*']],
        'hr-officer'         => ['HR Officer', ['dashboard.view', 'organogram.view', 'employees.view', 'employees.create', 'employees.edit', 'employees.export', 'recruitment.*', 'hr_actions.view', 'hr_actions.create', 'leave.view', 'leave.create', 'separation.view', 'separation.create', 'attendance.view', 'attendance.create', 'attendance.edit', 'shifts.view', 'reports.view', 'compliance.view']],
        'payroll-officer'    => ['Payroll Officer', ['dashboard.view', 'employees.view', 'attendance.view', 'wage_grades.*', 'payroll.view', 'payroll.create', 'payroll.edit', 'reports.*', 'separation.view']],
        'accounts'           => ['Accounts', ['dashboard.view', 'accounts.*', 'payroll.view', 'payroll.approve', 'commercial.view', 'procurement.view', 'reports.*']],
        'merchandiser'       => ['Merchandiser', ['dashboard.view', 'merchandising.*', 'procurement.view', 'procurement.create', 'inventory.view', 'production.view', 'qc.view', 'commercial.*', 'reports.view']],
        'store-keeper'       => ['Store Keeper', ['dashboard.view', 'inventory.*', 'procurement.view', 'procurement.create', 'merchandising.view']],
        'production-manager' => ['Production Manager', ['dashboard.view', 'production.*', 'qc.*', 'merchandising.view', 'inventory.view', 'attendance.view', 'reports.view']],
        'line-supervisor'    => ['Line Supervisor', ['dashboard.view', 'production.view', 'production.create', 'qc.view', 'qc.create', 'attendance.view']],
        'qc'                 => ['QC', ['dashboard.view', 'qc.*', 'production.view']],
        'worker'             => ['Worker (Self-service)', ['self_service.view']],
    ],

    // bundled fonts available in Appearance settings: key => [label, css family, files prefix]
    'fonts' => [
        'tiro-bangla'        => ['Tiro Bangla', 'Tiro Bangla', 'tiro-bangla', [400]],
        'hind-siliguri'      => ['Hind Siliguri', 'Hind Siliguri', 'hind-siliguri', [400, 600]],
        'noto-sans-bengali'  => ['Noto Sans Bengali', 'Noto Sans Bengali', 'noto-sans-bengali', [400, 600]],
        'noto-serif-bengali' => ['Noto Serif Bengali', 'Noto Serif Bengali', 'noto-serif-bengali', [400, 600]],
        'anek-bangla'        => ['Anek Bangla', 'Anek Bangla', 'anek-bangla', [400, 600]],
        'baloo-da-2'         => ['Baloo Da 2', 'Baloo Da 2', 'baloo-da-2', [400, 600]],
    ],

    // ready-made themes for Settings > Appearance
    'themes' => [
        'jamdani'  => ['label' => 'Jamdani Teal',   'primary' => '#0f766e', 'accent' => '#b45309', 'bg' => '#faf7f0', 'surface' => '#ffffff', 'text' => '#1f2937'],
        'indigo'   => ['label' => 'Indigo Denim',   'primary' => '#3f51b5', 'accent' => '#e0803a', 'bg' => '#f7f6f2', 'surface' => '#ffffff', 'text' => '#1e2235'],
        'forest'   => ['label' => 'Forest Green',   'primary' => '#2f6b3b', 'accent' => '#c2862e', 'bg' => '#f8f6ee', 'surface' => '#fffefa', 'text' => '#22281f'],
        'maroon'   => ['label' => 'Maroon Silk',    'primary' => '#8b2635', 'accent' => '#2f6f73', 'bg' => '#fbf6f1', 'surface' => '#ffffff', 'text' => '#2b1d1f'],
        'slate'    => ['label' => 'Slate Steel',    'primary' => '#334e68', 'accent' => '#d97706', 'bg' => '#f5f5f1', 'surface' => '#ffffff', 'text' => '#1f2933'],
        'saffron'  => ['label' => 'Saffron Cotton', 'primary' => '#b45309', 'accent' => '#0e7490', 'bg' => '#fdf8ef', 'surface' => '#fffdf8', 'text' => '#292524'],
    ],
];
