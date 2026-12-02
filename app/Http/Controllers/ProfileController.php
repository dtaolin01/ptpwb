<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Profil akun admin sendiri: username/email & password (Laravel Breeze). */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $request->user()->fill([
            'username' => $data['username'] ?: null,
            'email'    => $data['email'] ?: null,
        ])->save();

        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    }
}
