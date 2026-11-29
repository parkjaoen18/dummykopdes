<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    protected function user(): User
    {
        /** @var User $u */
        $u = auth()->user();

        return $u;
    }

    protected function ok(string $message)
    {
        return back()->with('success', $message);
    }
}
