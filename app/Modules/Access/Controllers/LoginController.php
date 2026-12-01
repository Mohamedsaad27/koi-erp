<?php

namespace App\Modules\Access\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Actions\AttemptLogin;
use App\Modules\Access\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('access::auth.login');
    }

    public function store(LoginRequest $request, AttemptLogin $attemptLogin): RedirectResponse
    {
        $attemptLogin->handle($request, $request->validated('email'), $request->validated('password'));

        return redirect()->intended(route('dashboard'));
    }
}
