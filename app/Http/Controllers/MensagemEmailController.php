<?php

namespace App\Http\Controllers;

use App\Mail\MensagemUsuarioMail;
use App\Models\User;
use App\Services\Notificacoes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MensagemEmailController extends Controller
{
    public function form()
    {
        return view('enviar-mensagem');
    }

    public function enviar(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'assunto' => ['required', 'string', 'max:255'],
            'mensagem' => ['required', 'string'],
        ]);

        app(Notificacoes::class)->registrar(User::where('email', $request->email)->firstOrFail(),
            $request->assunto, $request->mensagem, $request->user(), null, false);

        try {
            Mail::to($request->email)->send(new MensagemUsuarioMail($request->assunto, $request->mensagem));
        } catch (TransportExceptionInterface $exception) {
            return back()->withErrors(['email' => 'A mensagem foi salva nas notificações do usuário, mas não foi possível entregar o e-mail.']);
        }

        return back()->with('status', 'Mensagem enviada com sucesso!');
    }
}
