<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class CustomLoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user() ?? auth()->user();
        $redirectTo = $user?->is_admin ? '/admin' : '/';
        return redirect($redirectTo);
    }
}
