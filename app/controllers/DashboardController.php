<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;
use App\Models\Criteria;
use App\Models\Student;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        Response::ok([
            'stats' => Student::stats(),
            'top' => Student::top(5),
            'criteria' => Criteria::all(),
        ]);
    }
}
