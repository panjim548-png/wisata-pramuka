<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LayananWisata;
use App\Models\Penginapan;

final class HomeController
{
    public function index(): void
    {
        \render('home', [
            'stays' => Penginapan::available(),
            'services' => LayananWisata::active(),
        ]);
    }
}
