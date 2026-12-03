<?php

return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:2048'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
