<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\Activity\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        ActivityLogger::record('profile.updated', 'Profil diperbarui');

        return redirect()->route('admin.profile.edit')->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        // Cast 'hashed' pada model User menghash kata sandi lewat Hash facade.
        $request->user()->update(['password' => $request->validated('password')]);
        $request->session()->regenerate();

        ActivityLogger::record('password.changed', 'Kata sandi diganti');

        return redirect()->route('admin.profile.edit')->with('status', 'Kata sandi berhasil diganti.');
    }
}