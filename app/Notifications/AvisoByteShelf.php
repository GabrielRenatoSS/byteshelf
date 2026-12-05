<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AvisoByteShelf extends Notification
{
    public function __construct(public array $dados) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->dados;
    }
}
