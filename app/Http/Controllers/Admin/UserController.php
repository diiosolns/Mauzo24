<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

/**
 * Platform-admin user directory (read-only in Phase 1).
 * The routes existed but pointed to a class that did not exist.
 */
class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('id', 'desc')->get();

        return view('backend.admin.user.users', ['users' => $users]);
    }

    public function show($user)
    {
        $user = User::findOrFail($user);

        return view('backend.admin.user.show', ['user' => $user]);
    }

    public function edit($user)
    {
        return $this->notAvailable();
    }

    public function store()
    {
        return $this->notAvailable();
    }

    public function update($user)
    {
        return $this->notAvailable();
    }

    public function delete($user)
    {
        return $this->notAvailable();
    }

    public function notAvailable()
    {
        return redirect()->route('admin.users.index')
            ->with('error', 'This administration feature is not available yet.');
    }
}
