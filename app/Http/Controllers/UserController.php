<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function user()
    {
        $users = User::with('branch')
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('owner.user', compact('users'));
    }

    public function edit(User $user)
    {
        $branches = Branch::orderBy('branch_name')->get();

        return view('owner.users.edit', compact('user', 'branches'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'branch_id' => [
                Rule::requiredIf($user->role === 'staff'),
                'nullable',
                'integer',
                'exists:branches,id',
            ],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (filled($validated['password'] ?? null)) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()
            ->route('owner.user')
            ->with('success', 'User account updated successfully.');
    }
}
