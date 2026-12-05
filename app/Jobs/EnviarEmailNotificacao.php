<?php

namespace App\Jobs;

use App\Mail\MensagemUsuarioMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;

class EnviarEmailNotificacao implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(public string $notificationId)
    {
        $this->onConnection('database');
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        $notification = DatabaseNotification::find($this->notificationId);
        $user = $notification?->notifiable;
        if (! $user || ! $user->receber_emails_notificacoes) {
            return;
        }
        Mail::to($user->email)->send(new MensagemUsuarioMail(
            $notification->data['titulo'],
            $notification->data['mensagem'],
            isset($notification->data['link']) ? url($notification->data['link']) : null
        ));
    }
}
