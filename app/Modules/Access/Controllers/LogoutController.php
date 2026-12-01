<?php

namespace App\Modules\Access\Controllers;

use App\Http\Controllers\Controller;
use App\Shared\Audit\RecordAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request, RecordAudit $audit): RedirectResponse
    {
        $audit->handle('auth.logout', $request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('access.login');
    }
}
