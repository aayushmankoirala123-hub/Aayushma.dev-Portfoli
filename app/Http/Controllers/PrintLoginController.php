<?php

namespace App\Http\Controllers;

use App\Support\PrintOwner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PrintLoginController extends Controller
{
    public function create(Request $request, PrintOwner $owner): View|RedirectResponse
    {
        if ($owner->authenticated($request->session())) {
            return to_route('lab-prints.desk');
        }

        return view('lab-prints.login');
    }

    public function store(Request $request, PrintOwner $owner): RedirectResponse
    {
        $username = $request->post('username');
        $password = $request->post('password');

        if (! is_string($username) || ! is_string($password)
            || ! $owner->attempt($request->session(), $username, $password)) {
            return to_route('lab-prints.login')->withErrors([
                'password' => 'Could not sign in. Check your username and password.',
            ]);
        }

        return to_route('lab-prints.desk');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('lab-prints.login');
    }
}
