<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Makes the first login of a new site, in the browser. It is open to anyone who can reach the site,
 * so it answers 404 as soon as there is a login; later ones are made with tkcrm:create-user.
 */
class SetupController extends Controller
{
    public function create(): View
    {
        abort_if(User::exists(), 404);

        return view('auth.setup', ['timezones' => DateTimeZone::listIdentifiers()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if(User::exists(), 404);

        // Emails are stored in lower case, and SQLite compares them exactly.
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $account = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Counted after the insert, which holds SQLite's write lock: of two posts at once, one is the first.
        $user = DB::transaction(function () use ($account) {
            $user = User::create($account);
            abort_if(User::count() > 1, 404);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Your login is made. Next, add your own business as a company and choose it as the owner under Settings.');
    }
}
