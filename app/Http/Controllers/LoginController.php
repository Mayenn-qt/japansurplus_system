<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required','email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            if ($user->role === 'staff' && !$user->branch_id) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => 'This staff account is not assigned to a branch.']);
            }
            $request->session()->regenerate();
            $request->session()->forget('branch_id');

            if ($user->role === 'owner') {
                return redirect('/owner/dashboard');
            }

            $request->session()->put('branch_id', (int) $user->branch_id);

            return redirect()->route('staff.sales.pos');
        }

        return back()->with('error','Invalid email or password.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}