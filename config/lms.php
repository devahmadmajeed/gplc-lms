<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Browser tab title brand (format: "{brand} - {page title}")
    |--------------------------------------------------------------------------
    */
    'page_title_brand' => env('LMS_PAGE_TITLE_BRAND', 'Premier Law College'),

    /*
    |--------------------------------------------------------------------------
    | Idle session timeout (minutes)
    |--------------------------------------------------------------------------
    | Users are signed out after this many minutes without any request.
    | Keep in sync with SESSION_LIFETIME in .env (default 120 = 2 hours).
    */
    'session_idle_minutes' => (int) env('LMS_SESSION_IDLE_MINUTES', env('SESSION_LIFETIME', 120)),

    /*
    |--------------------------------------------------------------------------
    | External enquiry API key
    |--------------------------------------------------------------------------
    | Shared secret for server-to-server admission form submissions.
    | Send as the X-Api-Key request header. Leave empty to disable the API.
    */
    'enquiry_api_key' => env('LMS_ENQUIRY_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Portal favicons (browser tab icon per portal)
    |--------------------------------------------------------------------------
    | Replace paths with your own PNG/SVG/ICO files under public/ if needed.
    */
    'portal_favicons' => [
        'admin' => 'favicons/favicon.ico',
        'teacher' => 'favicons/teacher.ico',
        'student' => 'favicons/std1.ico',
        'default' => 'favicons/favicon.ico',
    ],

    /*
    |--------------------------------------------------------------------------
    | Document uploads (assignments, quizzes, submissions, modules)
    |--------------------------------------------------------------------------
    */
    'document_upload' => [
        'mimes' => 'pdf,doc,docx,jpg,jpeg,ppt,pptx',
        'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.ppt,.pptx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,image/jpeg',
        'hint' => 'PDF, DOCX, PPTX, or JPG',
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin navigation: Receipts link
    |--------------------------------------------------------------------------
    | When false, the Receipts item is hidden from the Finance accordion.
    | LMS_SHOW_RECEIPTS_IN_ADMIN_NAV=false
    */
    'show_receipts_in_admin_nav' => (bool) env('LMS_SHOW_RECEIPTS_IN_ADMIN_NAV', true),

    /*
    |--------------------------------------------------------------------------
    | Display date formats (UI only — database & <input type="date"> use Y-m-d)
    |--------------------------------------------------------------------------
    */
    'date_display_format' => 'd F Y',
    'date_input_placeholder' => '12-08-2026',
    'short_date_display_format' => 'd M',
    'datetime_display_format' => 'd F Y, h:i A',
    'datetime_24_display_format' => 'd F Y, H:i',
    'datetime_seconds_display_format' => 'd F Y, h:i:s A',

    /*
    |--------------------------------------------------------------------------
    | Semester transfer — tuition on promotion
    |--------------------------------------------------------------------------
    | When true, promoting a student to the next semester posts three tuition installments
    | on the new enrollment (amounts/discount from the previous semester's posted tuition,
    | else the admission fee snapshot) and leaves the previous semester ledger on the old enrollment.
    */
    'auto_seed_tuition_on_semester_transfer' => (bool) env('LMS_AUTO_SEED_TUITION_ON_SEMESTER_TRANSFER', true),

    /*
    |--------------------------------------------------------------------------
    | Staff assistants — permission labels & route map
    |--------------------------------------------------------------------------
    | Administrators have full access. Assistants need explicit permission keys.
    | null = any staff member; _admin_only = administrators only.
    */
    'staff_permission_labels' => [
        'students' => 'Students & admissions',
        'fees' => 'Finance & fees',
        'academic' => 'Academic (batches, teachers, exams, attendance)',
        'operations' => 'Operations (announcements, staff HR)',
        'accounts' => 'Accounts (expenses, day close, chart of accounts)',
        'portals' => 'Portal sign-in links',
        'system' => 'Institute settings & tutorials',
    ],

    'staff_route_permissions' => [
        'dashboard' => null,
        'profile.edit' => null,
        'profile.update' => null,
        'students.operations' => 'operations',
        'students.operations.search' => 'operations',
        'students.*' => 'students',
        'enquiries.*' => 'students',
        'interviews.*' => 'students',
        'fees.challan-settings' => '_admin_only',
        'fees.challan-settings.update' => '_admin_only',
        'fees.*' => 'fees',
        'academic.*' => 'academic',
        'batches.*' => 'academic',
        'teachers.*' => 'academic',
        'timetable.*' => 'academic',
        'timetable.documents.*' => 'academic',
        'course-outlines.*' => 'academic',
        'course-outline-files.*' => 'academic',
        'assignments.*' => 'academic',
        'quizzes.*' => 'academic',
        'attendance.sheets' => '_admin_only',
        'attendance.sheets.print' => '_admin_only',
        'attendance.*' => 'academic',
        'marksheets.*' => 'academic',
        'result-cards.*' => 'academic',
        'awarding-sheets.*' => 'academic',
        'mid-term-results.*' => 'academic',
        'exam-settings.*' => 'academic',
        'online-classes.*' => 'academic',
        'important-materials.*' => 'academic',
        'announcements.*' => 'operations',
        'course-feedback.reports.*' => '_admin_only',
        'course-feedback.*' => 'operations',
        'updates.*' => 'operations',
        'accounting.*' => 'accounts',
        'staff.*' => 'operations',
        'login' => null,
        'login.teacher' => null,
        'login.student' => null,
        'settings.index' => 'system',
        'settings.update' => 'system',
        'settings.tutorial-videos' => 'system',
        'settings.tutorial-videos.update' => 'system',
        'settings.users' => '_admin_only',
        'settings.users.*' => '_admin_only',
        'settings.roles' => '_admin_only',
        'settings.audit' => '_admin_only',
        'library.*' => '_admin_only',
        'librarian.*' => '_admin_only',
        'librarians.*' => '_admin_only',
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin navigation
    |--------------------------------------------------------------------------
    | type "flat" = section heading + visible links (no collapse).
    | type "accordion" = collapsible group; open_patterns auto-expand when matched.
    | Each item: label, route, icon; optional "pattern" for active highlight on that row.
    */
    'admin_nav' => [
        [
            'type' => 'flat',
            'heading' => 'Overview',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home'],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'students',
            'label' => 'Students & admissions',
            'icon' => 'users',
            'open_patterns' => [
                'students.index',
                'students.show',
                'students.edit',
                'students.update',
                'students.export',
                'students.export.download',
                'students.purge',
                'students.deactivate',
                'students.roster-export',
                'students.roster-export.download',
                'students.fee-record',
                'students.fee-record.print',
                'students.fee-charges.update',
                'students.fee-charges.destroy',
                'students.accounts.*',
                'students.create',
                'students.store',
                'students.enrollment-slip.print',
                'students.progress',
                'enquiries.*',
                'interviews.*',
            ],
            'items' => [
                ['label' => 'Add Student', 'route' => 'students.create', 'icon' => 'user-plus', 'pattern' => ['students.create', 'students.store', 'students.enrollment-slip.print']],
                ['label' => 'Registered Students', 'route' => 'students.index', 'icon' => 'users', 'pattern' => ['students.index', 'students.show', 'students.edit', 'students.update', 'students.export', 'students.export.download', 'students.purge', 'students.deactivate', 'students.fee-record', 'students.fee-record.print', 'students.enrollment-slip.print', 'students.fee-charges.update', 'students.fee-charges.destroy', 'students.progress']],
                ['label' => 'Student Accounts', 'route' => 'students.accounts.index', 'icon' => 'identification', 'pattern' => ['students.accounts.index', 'students.accounts.update']],
                ['label' => 'Enquiries', 'route' => 'enquiries.index', 'icon' => 'chat', 'pattern' => ['enquiries.index', 'enquiries.create', 'enquiries.store', 'enquiries.edit', 'enquiries.update', 'enquiries.destroy', 'enquiries.offer-letter', 'enquiries.offer-letter.download', 'enquiries.offer-letter.email']],
                ['label' => 'Interviews', 'route' => 'interviews.index', 'icon' => 'clipboard', 'pattern' => ['interviews.index', 'interviews.store', 'interviews.show', 'interviews.update', 'interviews.print', 'interviews.challans.create', 'interviews.challans.store', 'interviews.challans.edit', 'interviews.challans.update', 'interviews.challans.print', 'enquiries.create', 'enquiries.edit', 'enquiries.store', 'enquiries.update', 'enquiries.destroy']],
                ['label' => 'Student Record', 'route' => 'students.roster-export', 'icon' => 'document-text', 'pattern' => ['students.roster-export', 'students.roster-export.download']],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'fees',
            'label' => 'Finance',
            'icon' => 'banknotes',
            'open_patterns' => ['fees.*'],
            'items' => [
                ['label' => 'Challans', 'route' => 'fees.challans', 'icon' => 'document-text', 'pattern' => ['fees.challans', 'fees.challans.students', 'fees.challans.print-individual', 'fees.challans.print-batch', 'fees.challans.print', 'fees.monthly-challan', 'fees.receipts.show', 'fees.receipts.print']],
                ['label' => 'Challan Setting', 'route' => 'fees.challan-settings', 'icon' => 'cog', 'pattern' => ['fees.challan-settings', 'fees.challan-settings.update'], 'admin_only' => true],
                ['label' => 'Receipts', 'route' => 'fees.receipts', 'icon' => 'receipt', 'pattern' => ['fees.receipts', 'fees.receipts.store', 'fees.receipts.students', 'fees.receipts.due-form']],
                ['label' => 'Receipts history', 'route' => 'fees.receipts.history', 'icon' => 'document-text', 'pattern' => ['fees.receipts.history', 'fees.receipts.show', 'fees.receipts.print', 'fees.receipts.add-fine', 'fees.receipts.remove-fine']],
                ['label' => 'Void receipt', 'route' => 'fees.void-receipt', 'icon' => 'document'],
                ['label' => 'Update fee', 'route' => 'fees.update', 'icon' => 'cog', 'pattern' => ['fees.update', 'fees.update.store', 'fees.update.student-prefill']],
                ['label' => 'Revise discount', 'route' => 'fees.revise-discount', 'icon' => 'cog', 'pattern' => ['fees.revise-discount', 'fees.revise-discount.store', 'fees.revise-discount.student-prefill']],
                ['label' => 'Edit funds', 'route' => 'fees.edit-funds', 'icon' => 'banknotes', 'pattern' => ['fees.edit-funds', 'fees.edit-funds.charges']],
                ['label' => 'Void discount', 'route' => 'fees.void-discount', 'icon' => 'document', 'pattern' => ['fees.void-discount', 'fees.void-discount.store']],
                ['label' => 'Balance sheet', 'route' => 'fees.balance-sheet', 'icon' => 'scale'],
                ['label' => 'Collection sheet', 'route' => 'fees.collection', 'icon' => 'table-cells'],
                ['label' => 'Transactions', 'route' => 'fees.transactions', 'icon' => 'arrows-right-left'],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'accounts',
            'label' => 'Accounts',
            'icon' => 'calculator',
            'open_patterns' => ['accounting.*'],
            'items' => [
                ['label' => 'Day close', 'route' => 'accounting.day-close', 'icon' => 'calendar', 'pattern' => ['accounting.day-close', 'accounting.day-close.*']],
                ['label' => 'Add balance', 'route' => 'accounting.balance', 'icon' => 'banknotes', 'pattern' => ['accounting.balance', 'accounting.day-close.balance.*']],
                ['label' => 'Categories', 'route' => 'accounting.categories', 'icon' => 'table-cells', 'pattern' => ['accounting.categories', 'accounting.expense-categories.*']],
                ['label' => 'Monthly report', 'route' => 'accounting.expenses', 'icon' => 'document-text', 'pattern' => ['accounting.expenses', 'accounting.expenses.print']],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'staff',
            'label' => 'Staff',
            'icon' => 'identification',
            'open_patterns' => ['teachers.*', 'librarians.*'],
            'items' => [
                ['label' => 'Teachers', 'route' => 'teachers.index', 'icon' => 'users', 'pattern' => ['teachers.index', 'teachers.create', 'teachers.store', 'teachers.edit', 'teachers.update', 'teachers.resign', 'teachers.destroy', 'teachers.accounts.index', 'teachers.accounts.update']],
                ['label' => 'Librarians', 'route' => 'librarians.index', 'icon' => 'identification', 'pattern' => ['librarians.*'], 'admin_only' => true],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'library',
            'label' => 'Library',
            'icon' => 'book-open',
            'open_patterns' => ['library.*'],
            'items' => [
                ['label' => 'Dashboard', 'route' => 'library.dashboard', 'icon' => 'home', 'pattern' => ['library.dashboard']],
                ['label' => 'Books', 'route' => 'library.books.index', 'icon' => 'book-open', 'pattern' => ['library.books.*']],
                ['label' => 'Holds', 'route' => 'library.holds.index', 'icon' => 'clipboard', 'pattern' => ['library.holds.*']],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'attendance',
            'label' => 'Attendance',
            'icon' => 'check-circle',
            'open_patterns' => [
                'attendance.*',
            ],
            'items' => [
                ['label' => 'Mark attendance', 'route' => 'attendance.index', 'icon' => 'check-circle', 'pattern' => ['attendance.index', 'attendance.store', 'attendance.update', 'attendance.shift-subject']],
                ['label' => 'Print attendance sheets', 'route' => 'attendance.sheets', 'icon' => 'document-text', 'pattern' => ['attendance.sheets', 'attendance.sheets.print'], 'admin_only' => true],
                ['label' => 'Attendance reports', 'route' => 'attendance.report', 'icon' => 'chart', 'pattern' => ['attendance.report', 'attendance.sessions.show', 'attendance.sessions.destroy']],
                ['label' => 'Student attendance report', 'route' => 'attendance.report.student', 'icon' => 'document-text', 'pattern' => ['attendance.report.student', 'attendance.report.student.students', 'attendance.report.student.print', 'attendance.report.section.print']],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'semester-hub',
            'label' => 'Semester hub',
            'icon' => 'layers',
            'open_patterns' => [
                'fees.generate',
                'fees.generate.*',
                'fees.generate.bulk*',
                'fees.class-funds*',
                'fees.prior-semester-dues*',
                'students.bulk-semester-transfer*',
            ],
            'items' => [
                [
                    'type' => 'group',
                    'label' => 'By section',
                    'open_patterns' => [
                        'fees.generate.bulk*',
                        'fees.class-funds*',
                        'students.bulk-semester-transfer*',
                    ],
                    'items' => [
                        ['label' => 'Bulk semester tuition', 'route' => 'fees.generate.bulk', 'icon' => 'layers', 'pattern' => ['fees.generate.bulk', 'fees.generate.bulk.students', 'fees.generate.bulk.store']],
                        ['label' => 'Whole class semester funds', 'route' => 'fees.class-funds', 'icon' => 'squares', 'pattern' => ['fees.class-funds', 'fees.class-funds.store', 'fees.class-funds.remove']],
                        ['label' => 'Whole class / semester promotion', 'route' => 'students.bulk-semester-transfer', 'icon' => 'arrows-right-left', 'pattern' => ['students.bulk-semester-transfer', 'students.bulk-semester-transfer.store']],
                    ],
                ],
                [
                    'type' => 'group',
                    'label' => 'Individual',
                    'open_patterns' => [
                        'fees.generate',
                        'fees.generate.store',
                    ],
                    'items' => [
                        ['label' => 'Generate semester fee', 'route' => 'fees.generate', 'icon' => 'document-text', 'pattern' => ['fees.generate', 'fees.generate.store']],
                    ],
                ],
                [
                    'type' => 'group',
                    'label' => 'Others',
                    'open_patterns' => [
                        'fees.prior-semester-dues*',
                    ],
                    'items' => [
                        ['label' => 'Prior semester dues', 'route' => 'fees.prior-semester-dues', 'icon' => 'layers', 'pattern' => ['fees.prior-semester-dues', 'fees.prior-semester-dues.export', 'fees.prior-semester-dues.print', 'fees.prior-semester-dues.show']],
                    ],
                ],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'academic',
            'label' => 'Academic',
            'icon' => 'academic-cap',
            'open_patterns' => [
                'academic.*',
                'batches.*',
                'timetable.*',
                'course-outlines.*',
                'course-outline-files.*',
                'assignments.*',
                'quizzes.tracking',
            ],
            'items' => [
                ['label' => 'Academic setup', 'route' => 'batches.index', 'icon' => 'squares', 'pattern' => ['batches.*', 'academic.years.*', 'academic.levels.*']],
                ['label' => 'Subjects', 'route' => 'academic.subjects.index', 'icon' => 'book-open', 'pattern' => 'academic.subjects.*'],
                ['label' => 'Timetable', 'route' => 'timetable.index', 'icon' => 'calendar', 'pattern' => 'timetable.*'],
                ['label' => 'Syllabus breakdown', 'route' => 'course-outlines.index', 'icon' => 'layers', 'pattern' => 'course-outlines.*'],
                ['label' => 'Course outlines', 'route' => 'course-outline-files.index', 'icon' => 'book-open', 'pattern' => 'course-outline-files.*'],
                ['label' => 'Assignments', 'route' => 'assignments.index', 'icon' => 'clipboard', 'pattern' => 'assignments.*'],
                ['label' => 'Assignment tracking', 'route' => 'assignments.tracking', 'icon' => 'chart', 'pattern' => 'assignments.tracking'],
                ['label' => 'Quiz tracking', 'route' => 'quizzes.tracking', 'icon' => 'document-text', 'pattern' => 'quizzes.tracking'],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'exam',
            'label' => 'Exam',
            'icon' => 'document-text',
            'open_patterns' => [
                'result-cards.*',
                'marksheets.*',
                'exam-settings.*',
                'awarding-sheets.*',
                'mid-term-results.*',
            ],
            'items' => [
                ['label' => 'Sessional & Mid Sheet', 'route' => 'marksheets.index', 'icon' => 'document-text', 'pattern' => ['marksheets.index', 'marksheets.print', 'marksheets.store']],
                ['label' => 'Mid Term results', 'route' => 'mid-term-results.index', 'icon' => 'chart', 'pattern' => ['mid-term-results.*', 'result-cards.*']],
                ['label' => 'Awarding sheet', 'route' => 'awarding-sheets.index', 'icon' => 'document-text', 'pattern' => ['awarding-sheets.index', 'awarding-sheets.print']],
                ['label' => 'Exam settings', 'route' => 'exam-settings.index', 'icon' => 'cog', 'pattern' => ['exam-settings.index', 'exam-settings.update'], 'admin_only' => true],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'operations',
            'label' => 'Operations',
            'icon' => 'sparkles',
            'open_patterns' => [
                'students.operations*',
                'students.section-transfer*',
                'students.transfers*',
                'announcements.*',
                'updates.*',
                'staff.*',
            ],
            'items' => [
                ['label' => 'Student workspace', 'route' => 'students.operations', 'icon' => 'user', 'pattern' => ['students.operations', 'students.operations.search']],
                ['label' => 'Section Transfer', 'route' => 'students.section-transfer', 'icon' => 'squares', 'pattern' => ['students.section-transfer', 'students.section-transfer.store', 'students.section-transfer.enrollments']],
                ['label' => 'Batch Transfer', 'route' => 'students.transfers', 'icon' => 'arrows-right-left', 'pattern' => ['students.transfers', 'students.transfers.store']],
                ['label' => 'Announcements', 'route' => 'announcements.index', 'icon' => 'bell', 'pattern' => 'announcements.*'],
                ['label' => 'Updates hub', 'route' => 'updates.index', 'icon' => 'sparkles', 'pattern' => 'updates.index'],
                ['label' => 'News', 'route' => 'updates.news', 'icon' => 'document-text', 'pattern' => 'updates.news'],
                ['label' => 'Events', 'route' => 'updates.events', 'icon' => 'calendar', 'pattern' => 'updates.events'],
                ['label' => 'Complaints', 'route' => 'updates.complaints', 'icon' => 'chat', 'pattern' => 'updates.complaints'],
                ['label' => 'Online lectures', 'route' => 'updates.lectures', 'icon' => 'presentation', 'pattern' => 'updates.lectures'],
                ['label' => 'Zoom links', 'route' => 'updates.zoom', 'icon' => 'link', 'pattern' => 'updates.zoom'],
                ['label' => 'HR staff module', 'route' => 'staff.index', 'icon' => 'identification', 'pattern' => 'staff.*'],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'feedback',
            'label' => 'Feedback',
            'icon' => 'chat',
            'open_patterns' => [
                'course-feedback.*',
            ],
            'items' => [
                ['label' => 'Feedback', 'route' => 'course-feedback.assignments.index', 'icon' => 'chat', 'pattern' => ['course-feedback.assignments.*', 'course-feedback.questions.*']],
                ['label' => 'Feedback Report', 'route' => 'course-feedback.reports.index', 'icon' => 'chart', 'pattern' => 'course-feedback.reports.*', 'admin_only' => true],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'portals',
            'label' => 'Portal sign-in',
            'icon' => 'book-open',
            'open_patterns' => ['login'],
            'items' => [
                ['label' => 'Teacher sign in', 'route' => 'login', 'route_params' => ['portal' => 'teacher'], 'portal' => 'teacher', 'icon' => 'presentation'],
                ['label' => 'Student sign in', 'route' => 'login', 'route_params' => ['portal' => 'student'], 'portal' => 'student', 'icon' => 'book-open'],
            ],
        ],
        [
            'type' => 'accordion',
            'id' => 'system',
            'label' => 'System',
            'icon' => 'cog',
            'open_patterns' => ['settings.*', 'profile.edit', 'profile.update'],
            'items' => [
                ['label' => 'Admin profile', 'route' => 'profile.edit', 'icon' => 'identification', 'pattern' => ['profile.edit', 'profile.update']],
                ['label' => 'Institute settings', 'route' => 'settings.index', 'icon' => 'cog', 'pattern' => 'settings.index'],
                ['label' => 'Tutorial videos', 'route' => 'settings.tutorial-videos', 'icon' => 'presentation', 'pattern' => ['settings.tutorial-videos', 'settings.tutorial-videos.update']],
                ['label' => 'Staff users', 'route' => 'settings.users.index', 'icon' => 'shield', 'pattern' => ['settings.users.*'], 'admin_only' => true],
                ['label' => 'Roles & policies', 'route' => 'settings.roles', 'icon' => 'identification', 'pattern' => ['settings.roles'], 'admin_only' => true],
                ['label' => 'Audit log', 'route' => 'settings.audit', 'icon' => 'document', 'pattern' => ['settings.audit'], 'admin_only' => true],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Challan print images (paths relative to public/)
    |--------------------------------------------------------------------------
    | Admin → Settings: separate "Bank challan" logo & stamp uploads (not receipt artwork).
    | Fallback: named files under public/images/challan, or LMS_CHALLAN_LOGO / LMS_CHALLAN_STAMP in .env.
    | Receipt logo uses public/images/reciept-logo only (see InstituteBranding).
    */
    'challan_logo' => env('LMS_CHALLAN_LOGO', 'images/challan/PLC.jpeg'),
    'challan_stamp' => env('LMS_CHALLAN_STAMP', 'images/challan/plc_stamp.jpeg'),

    /*
    |--------------------------------------------------------------------------
    | Student roll number prefix (fallback when not set in Settings)
    |--------------------------------------------------------------------------
    | Shown on roll fields, student login, and lists as e.g. PLC-101. Settings
    | → General overrides this per institute. LMS_ROLL_PREFIX=PLC in .env
    */
    'roll_prefix' => env('LMS_ROLL_PREFIX', 'PLC'),

    /*
    |--------------------------------------------------------------------------
    | Public URL prefix for uploaded files (disk public)
    |--------------------------------------------------------------------------
    | Browser path under APP_URL, without leading slash.
    | Hostinger (no storage symlink): storage/app/public
    | Local with php artisan storage:link: storage
    */
    'public_storage_url_prefix' => env('LMS_PUBLIC_STORAGE_URL_PREFIX', 'storage/app/public'),

    /*
    |--------------------------------------------------------------------------
    | Assignment grading schemes
    |--------------------------------------------------------------------------
    */
    'assignment_grading_schemes' => [
        'percentage' => 'Percentage',
        'marks' => 'Numbers / Marks',
        'pfmd' => 'Pass / Fail / Merit / Distinction',
    ],

    'assignment_pfmd_grades' => [
        'pass' => 'Pass',
        'fail' => 'Fail',
        'merit' => 'Merit',
        'distinction' => 'Distinction',
    ],

    /*
    |--------------------------------------------------------------------------
    | Institute timezone (default; overridden in Settings → Institute)
    |--------------------------------------------------------------------------
    */
    'app_timezone' => env('LMS_APP_TIMEZONE', 'Asia/Karachi'),

    'timezones' => [
        'UTC' => 'UTC',
        'Asia/Karachi' => 'Pakistan (PKT)',
        'Asia/Dubai' => 'UAE (GST)',
        'Asia/Riyadh' => 'Saudi Arabia (AST)',
        'Asia/Kolkata' => 'India (IST)',
        'Europe/London' => 'United Kingdom (GMT/BST)',
        'America/New_York' => 'US Eastern',
        'America/Chicago' => 'US Central',
        'America/Los_Angeles' => 'US Pacific',
    ],

    /*
    |--------------------------------------------------------------------------
    | Student fee cache (outstanding balance, search pickers)
    |--------------------------------------------------------------------------
    | Version counter invalidates per-student cache when charges/payments change.
    | TTL is a safety net only — observers bump the version on every write.
    */
    'student_fee_cache' => [
        'enabled' => env('LMS_STUDENT_FEE_CACHE', true),
        'ttl_seconds' => (int) env('LMS_STUDENT_FEE_CACHE_TTL', 3600),
    ],
];
