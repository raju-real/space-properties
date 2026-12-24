<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string|max:100',
        ]);

        // Staff can sign in with username, email or staff ID
        $user = User::where('username', $data['username'])
            ->orWhere('email', $data['username'])
            ->orWhere('staff_id', $data['username'])
            ->first();

        $history = [
            'username' => $data['username'],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'logged_in_at' => now(),
        ];

        if (! $user || ! Auth::getProvider()->validateCredentials($user, ['password' => $data['password']])) {
            LoginHistory::create($history + ['user_id' => $user->id ?? null, 'success' => false]);
            throw ValidationException::withMessages(['username' => __('Invalid username or password.')]);
        }

        if (! $user->is_active) {
            LoginHistory::create($history + ['user_id' => $user->id, 'success' => false]);
            throw ValidationException::withMessages(['username' => __('Your account has been deactivated. Please contact the administrator.')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $login = LoginHistory::create($history + ['user_id' => $user->id, 'success' => true]);
        $request->session()->put('login_history_id', $login->id);
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        if ($id = $request->session()->get('login_history_id')) {
            LoginHistory::whereKey($id)->update(['logged_out_at' => now()]);
        }
        ActivityLog::record('logout', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
