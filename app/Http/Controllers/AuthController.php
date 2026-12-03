<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Enums\Role;
use App\Support\Enums\UserStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register', [
            'roles' => [Role::Customer, Role::Cook, Role::Restaurant, Role::Delivery],
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', 'in:customer,cook,restaurant,delivery'],
            'terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $role = Role::from($data['role']);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => $role,
                'status' => UserStatus::Active,
            ]);

            $defaults = [
                'latitude' => 22.5726459,
                'longitude' => 88.3638953,
                'address' => 'Kolkata, West Bengal',
            ];

            match ($role) {
                Role::Customer => $user->customerProfile()->create(),
                Role::Cook => $user->cookProfile()->create([
                    'kitchen_name' => $data['name']."'s Kitchen",
                    'tagline' => 'Fresh home-style Bengali meals',
                    'cuisine_type' => 'Bengali home-style',
                    'is_verified' => false,
                    'is_available' => true,
                ] + $defaults),
                Role::Restaurant => $user->restaurantProfile()->create([
                    'name' => $data['name'].' Restaurant',
                    'address' => $defaults['address'],
                    'latitude' => $defaults['latitude'],
                    'longitude' => $defaults['longitude'],
                    'is_verified' => false,
                    'is_open' => true,
                ]),
                Role::Delivery => $user->deliveryProfile()->create([
                    'vehicle_type' => 'bike',
                    'is_available' => false,
                ]),
                default => null,
            };

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute())
            ->with('success', 'Welcome to Ranna Bari! Your account is ready.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'These credentials do not match our records.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->dashboardRoute()))
            ->with('success', 'Welcome back, '.$request->user()->name.'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been signed out.');
    }
}
