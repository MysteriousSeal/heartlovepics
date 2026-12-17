<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Support\UsernameGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function suggestUsername(): JsonResponse
    {
        return response()->json(['username' => UsernameGenerator::generate()]);
    }

    /** Live "is this username free?" check for the sign-up form. */
    public function checkUsername(Request $request): JsonResponse
    {
        $rules = (new RegisterRequest)->rules()['username'];
        $validator = Validator::make(['username' => trim((string) $request->query('username'))], ['username' => $rules]);

        if ($validator->fails()) {
            return response()->json(['available' => false, 'message' => $validator->errors()->first('username')]);
        }

        return response()->json(['available' => true]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $username = $request->input('username');

        $user = User::create([
            'name' => $username,
            'username' => $username,
            'email' => null,
            'password' => $request->input('password'),
            'is_admin' => false,
            'terms_accepted_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'Welcome to HeartLovePics!');
    }
}