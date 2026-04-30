<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function home()
    {
        // Redirect to the admin landing section edit page
        return redirect('/admins/sections/landing/edit');
    }
}
