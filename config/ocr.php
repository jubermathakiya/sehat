<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tesseract OCR binary
    |--------------------------------------------------------------------------
    |
    | Leave null to auto-detect common Windows/Linux install paths.
    | Example Windows: C:\Program Files\Tesseract-OCR\tesseract.exe
    |
    */
    'tesseract_path' => env('TESSERACT_PATH'),

    'language' => env('TESSERACT_LANG', 'eng'),

    /*
    |--------------------------------------------------------------------------
    | OCR tuning
    |--------------------------------------------------------------------------
    */
    'psm' => (int) env('TESSERACT_PSM', 6),
    'oem' => (int) env('TESSERACT_OEM', 3),
    'timeout' => (int) env('TESSERACT_TIMEOUT', 120),

];
