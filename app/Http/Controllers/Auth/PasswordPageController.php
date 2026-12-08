<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordPageController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('auth.change-password', [
            'layout' => $user->layoutViewName(),
            'user' => $user,
        ]);
    }
}
