<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;

class PermissionRequestCreated extends Notification
{
    use Queueable;

    public $permissionRequest;

    public function __construct($permissionRequest)
    {
        $this->permissionRequest = $permissionRequest;
    }

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Permission Request')
            ->greeting('A new permission request has been submitted.')
            ->line("User: {$this->permissionRequest->user->name}")
            ->line("Permission: {$this->permissionRequest->permission_name}")
            ->line("Reason: {$this->permissionRequest->reason}")
            ->action('Review Request', url('/permission-requests'));
    }

    public function toDatabase($notifiable)
    {
        return [
            'permission_request_id' => $this->permissionRequest->id,
            'user_id' => $this->permissionRequest->user_id,
            'user_name' => $this->permissionRequest->user->name,
            'permission_name' => $this->permissionRequest->permission_name,
            'reason' => $this->permissionRequest->reason,
            'message' => "{$this->permissionRequest->user->name} requested permission: {$this->permissionRequest->permission_name}",
            'url' => url('/permission-requests'),
        ];
    }

    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'permission_request_id' => $this->permissionRequest->id,
            'user_name' => $this->permissionRequest->user->name,
            'permission_name' => $this->permissionRequest->permission_name,
            'message' => "New permission request from {$this->permissionRequest->user->name}",
            'url' => url('/permission-requests'),
        ]);
    }
}
