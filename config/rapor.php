<?php

declare(strict_types=1);

return [
    // Opsional: path/nama executable Python untuk parser PDF rapor.
    'python_binary' => env('RAPOR_PYTHON_BINARY'),

    // Lokasi skrip parser PDF (pdfplumber).
    'parser_script' => base_path('scripts/rapor/parse_rapor.py'),

    // Batas ukuran berkas impor (KB).
    'max_import_kb' => 10240,

    // Batas ukuran satu berkas PDF rapor e-Rapor yang diunggah lewat push (KB).
    'max_pdf_kb' => (int) env('RAPOR_MAX_PDF_KB', 10240),

    // Ambang default "perlu perhatian" bila belum diatur di tabel settings.
    'ambang_default' => 75,
];
