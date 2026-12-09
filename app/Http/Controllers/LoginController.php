<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function authenticate(Request $request)
    {
        $credenciais = $request->validate([
            'email' => ['required'],
            'password' => ['required'],
        ]);
        $credenciais['email'] = strtolower(trim($credenciais['email']));

        if (Auth::attempt($credenciais)) {
            $request->session()->regenerate();

            if ($request->user()->precisaAceitarRegulamento()) {
                $request->session()->forget('url.intended');

                return redirect()->route('regulamento.show');
            }

            return redirect()->intended(route('home'));
        } else {
            return back()->withErrors([
                'email' => 'Usuário ou senha incorretos.',
            ])->onlyInput('email');
        }
    }

    public function logout(Request $request)
    {
        cookie()->queue(cookie()->forget('carrinho'));
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
