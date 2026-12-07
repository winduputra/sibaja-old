<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FrontController extends Controller
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request  = $request;
    }

    public function index()
    {
        // Login page temporarily disabled (Desember 2026 revision).
        // Visitors are signed in automatically as the default non-admin user
        // so every authenticated menu can be accessed without credentials.
        if (Auth::check()) {
            return redirect()->intended(route('home'));
        }

        $defaultUser = User::query()
            ->where('role_id', '!=', 1)
            ->orderBy('id')
            ->first();

        if (! $defaultUser) {
            $defaultUser = User::query()->orderBy('id')->first();
        }

        if (! $defaultUser) {
            return view('auth.login');
        }

        Auth::login($defaultUser);
        $this->request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function report()
    {
        return view('dashboard.index');
    }
}
