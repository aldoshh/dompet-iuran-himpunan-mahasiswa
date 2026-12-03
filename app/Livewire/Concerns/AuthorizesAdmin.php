<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait AuthorizesAdmin
{
    /**
     * Ensure the current admin guard user is a Ketua or Admin.
     */
    protected function authorizeAdmin(): void
    {
        $user = Auth::guard('admin')->user();

        abort_unless(
            $user instanceof User && in_array($user->role, ['ketua', 'admin'], true),
            403,
            'Akses hanya tersedia untuk Ketua atau Admin.'
        );
    }
}
