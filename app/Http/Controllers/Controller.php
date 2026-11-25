<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Pastikan user login boleh mengelola konten milik mapel tertentu. */
    protected function authorizeMapel(int $mapelId): void
    {
        abort_unless(
            auth()->user()->bolehKelolaMapel($mapelId),
            403,
            'Anda tidak ditugaskan pada mata pelajaran ini.'
        );
    }
}
