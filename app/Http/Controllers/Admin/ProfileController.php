<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'email' => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Password::min(6)],
        ]);

        $user->fill(collect($data)->only(['name', 'phone', 'email'])->all());
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        return back()->with('success', __('Profile updated successfully.'));
    }

    /** Remember the user's collapsed / expanded sidebar (no activity log entry for a display preference) */
    public function sidebar(Request $request)
    {
        $request->validate(['collapsed' => 'required|boolean']);
        $request->user()->forceFill(['sidebar_collapsed' => $request->boolean('collapsed')])->saveQuietly();
        \App\Support\QueryCache::bump('users');

        return response()->json(['ok' => true]);
    }
}
