<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PaymentDueReminder extends Notification
{
    /**
     * @param  array<string, mixed>|null  $item  Pago individual (o null solo en prueba sin pagos próximos)
     */
    public function __construct(
        public ?array $item = null,
        public bool $isTest = false,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->buildTitle(),
            'body' => $this->buildBody(),
            'item' => $this->item,
            'url' => url('/agenda'),
            'is_test' => $this->isTest,
        ];
    }

    public function toWebPush(object $notifiable, mixed $notification): WebPushMessage
    {
        $tag = $this->isTest
            ? 'cinsdei-test-' . ($this->item['key'] ?? time())
            : 'cinsdei-pago-' . ($this->item['key'] ?? md5($this->buildBody()));

        return (new WebPushMessage)
            ->title($this->buildTitle())
            ->icon('/logo.png')
            ->badge('/logo.png')
            ->body($this->buildBody())
            ->tag($tag)
            ->vibrate([200, 100, 200, 100, 300])
            ->options(['TTL' => 43200])
            ->data([
                'url' => url('/agenda'),
                'renotify' => true,
                'chime' => true,
            ]);
    }

    public function buildTitle(): string
    {
        if (!$this->item) {
            return 'CINSDEI App · Alertas activas';
        }

        $days = (int) ($this->item['days_left'] ?? 0);
        $when = match (true) {
            $days === 0 => 'Pago vence HOY',
            $days === 1 => 'Pago vence mañana',
            default => "Pago en {$days} días",
        };

        return $this->isTest
            ? "CINSDEI App · Prueba ({$when})"
            : "CINSDEI App · {$when}";
    }

    public function buildBody(): string
    {
        if (!$this->item) {
            return 'Tus recordatorios de fechas límite de pago (7 días antes, 3 días antes y el mismo día) llegarán en este dispositivo.';
        }

        $afiliado = (string) ($this->item['afiliado'] ?? 'Afiliado');
        $label = (string) ($this->item['label'] ?? 'Pago programado');
        $dueDate = !empty($this->item['due_date'])
            ? Carbon::parse((string) $this->item['due_date'])->format('d/m/Y')
            : '';

        $footer = $dueDate !== '' ? "Fecha límite: {$dueDate}" : '';
        if (isset($this->item['amount']) && $this->item['amount'] !== null && (float) $this->item['amount'] > 0) {
            $monto = '$' . number_format((float) $this->item['amount'], 0);
            $footer = $footer !== '' ? "{$footer} · Monto: {$monto}" : "Monto: {$monto}";
        }

        return implode("\n", array_filter([$afiliado, $label, $footer], fn ($line) => $line !== ''));
    }
}
