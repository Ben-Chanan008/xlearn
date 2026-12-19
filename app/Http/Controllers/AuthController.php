<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    //
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $remember = $request->remember === 'on';

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            return redirect()->intended("{$request->user()->role}/dashboard");
        }

        return back()->withErrors(['email' => 'Credentials do not match our records!']);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Logout Success');
    }

    public function register(Request $request)
    {
        $information = $request->validate([
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => 'required|unique:App\Models\User|email',
            'password' => Password::defaults(),
            'date_of_birth' => 'required|date',
            'gender' => 'required',
            'address' => 'required',
            'province' => 'required',
            'phone' => 'required',
            // Admins are never made from the sign-up form
            'role' => ['required', Rule::in(['student', 'instructor'])],
        ]);

        // role isn't fillable, so it's set here on purpose
        $user = User::make(Arr::except($information, 'role'))
            ->forceFill(['role' => $information['role']]);
        $user->save();

        Auth::login($user);

        // Back to what they were doing, e.g. enrolling in a course
        return redirect()->intended(route('dashboard'))->with('success', 'Registration Success!');
    }
}
