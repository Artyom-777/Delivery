<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $validated = $request->validated();
    
        $user = DB::transaction(function () use ($validated) {
    
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
            ]);
    
            if ($user->role === 'courier') {
                $user->courierProfile()->create([
                    'approval_status' => 'pending',
                    'is_available' => false,
                ]);
            }
    
            return $user;
        });
    
        Auth::login($user);
    
        $request->session()->regenerate();
    
        return redirect()->route('home')
            ->with('success', 'Հաջողությամբ գրանցվեցիք։');
    }
}
