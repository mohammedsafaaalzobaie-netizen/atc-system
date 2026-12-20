<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The signed-in user's own profile: name, email, photo and password.
 * Roles and permissions are not editable here (Super Admin only, on the users page).
 */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()->load('roles')]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [], [
            'name' => __('الاسم'),
            'email' => __('البريد الإلكتروني'),
            'avatar' => __('الصورة الشخصية'),
        ]);

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');

            if ($path === false) {
                return back()->withErrors(['avatar' => __('تعذّر حفظ الصورة على السيرفر.')]);
            }

            $this->deleteAvatarFile($user->avatar_path);
            $user->avatar_path = $path;
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->save();

        return redirect()->route('profile.edit')->with('success', __('تم حفظ الملف الشخصي بنجاح'));
    }

    public function destroyAvatar(Request $request)
    {
        $user = $request->user();
        $this->deleteAvatarFile($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        return redirect()->route('profile.edit')->with('success', __('تم حذف الصورة الشخصية'));
    }

    public function updatePassword(Request $request)
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], [
            'current_password' => __('كلمة المرور الحالية'),
            'password' => __('كلمة المرور الجديدة'),
        ]);

        $request->user()->forceFill(['password' => Hash::make($request->input('password'))])->save();

        return redirect()->route('profile.edit')->with('success', __('تم تغيير كلمة المرور بنجاح'));
    }

    private function deleteAvatarFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'avatars/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
