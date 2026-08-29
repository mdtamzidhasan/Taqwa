<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DonationController extends Controller
{
    public function create(): View
    {
        return view('public.donations.create');
    }
}
