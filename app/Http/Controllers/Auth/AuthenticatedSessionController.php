<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final readonly class AuthenticatedSessionController
{
    public function create(): View
    {
        return view(view: 'pages::auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => prepareInput(value: $request->input(key: 'email'))]);

        $request->validate(rules: [
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        if (!Auth::attempt(credentials: $request->only('email', 'password'), remember: $request->boolean(key: 'remember'))) {
            throw ValidationException::withMessages(messages: [
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(default: '/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(to: '/');
    }
}
