<?php

return [
    'display_timezone' => env('SMS_DISPLAY_TIMEZONE', 'Asia/Phnom_Penh'),

    'attendance_teacher_edit_window_days' => (int) env('SMS_ATTENDANCE_EDIT_WINDOW_DAYS', 7),

    'default_currency' => env('SMS_DEFAULT_CURRENCY', 'USD'),

    'grading_scale' => [
        ['min' => 90.00, 'letter' => 'A', 'gpa' => 4.00, 'label_km' => 'ល្អប្រសើរ', 'passed' => true],
        ['min' => 80.00, 'letter' => 'B', 'gpa' => 3.50, 'label_km' => 'ល្អណាស់', 'passed' => true],
        ['min' => 70.00, 'letter' => 'C', 'gpa' => 3.00, 'label_km' => 'ល្អ', 'passed' => true],
        ['min' => 60.00, 'letter' => 'D', 'gpa' => 2.50, 'label_km' => 'ល្អបង្គួរ', 'passed' => true],
        ['min' => 50.00, 'letter' => 'E', 'gpa' => 2.00, 'label_km' => 'មធ្យម', 'passed' => true],
        ['min' => 0.00,  'letter' => 'F', 'gpa' => 0.00, 'label_km' => 'ខ្សោយ / ធ្លាក់', 'passed' => false],
    ],
];
