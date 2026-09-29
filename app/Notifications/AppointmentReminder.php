<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;
use NotificationChannels\WebPush\WebPushChannel;
use Carbon\Carbon;

class AppointmentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public $appointment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Appointment $appointment)
    {
        $this->appointment = $appointment;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $time = Carbon::parse($this->appointment->start_time)->format('d/m/Y h:i A');
        return (new MailMessage)
                    ->subject('Recordatorio de Cita: ' . $this->appointment->title)
                    ->greeting('Hola ' . $notifiable->name . ',')
                    ->line('Tienes un recordatorio para la cita: **' . $this->appointment->title . '**')
                    ->line('Fecha y hora: ' . $time)
                    ->action('Ver Agenda', url('/agenda'))
                    ->line('¡Gracias por usar nuestro sistema!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'title' => $this->appointment->title,
            'start_time' => $this->appointment->start_time,
            'message' => 'Recordatorio de cita: ' . $this->appointment->title
        ];
    }

    /**
     * Get the web push representation of the notification.
     *
     * @param  mixed  $notifiable
     * @param  mixed  $notification
     * @return \Illuminate\Notifications\Messages\WebPushMessage
     */
    public function toWebPush($notifiable, $notification)
    {
        $time = Carbon::parse($this->appointment->start_time)->format('h:i A');
        return (new WebPushMessage)
            ->title('Recordatorio: ' . $this->appointment->title)
            ->icon('/icon.png')
            ->body('Tu cita empieza a las ' . $time)
            ->action('Ver', 'view_agenda')
            ->data(['url' => url('/agenda')]);
    }
}
