<?php

/*
|--------------------------------------------------------------------------
| Public RFQ form
|--------------------------------------------------------------------------
| Attachment limits follow the RECOMMENDED default of owner decision O2
| (docs/DECISION_REGISTER.md). O2 is still pending: change these values
| once the owner decides; no code change is needed.
*/

return [
    'attachments' => [
        // Extension => accepted MIME types as detected from the file content.
        'types' => [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        ],
        'max_kilobytes' => 10240,
        'max_files' => 5,
    ],

    'items' => [
        'max' => 10,
    ],

    // Spam protection (08 §Proteksi spam): honeypot, minimum time on the form, rate limits.
    'spam' => [
        'minimum_seconds' => 3,
        'per_ip_per_hour' => 10,
        'per_email_per_hour' => 5,
    ],
];
