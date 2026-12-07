<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PemanduWisata;
use App\Models\LayananWisata;

final class PemanduWisataController
{
    public function index(): array
    {
        return PemanduWisata::active();
    }

    public function services(): void
    {
        \render('wisata/index', ['services' => LayananWisata::active()]);
    }
}
