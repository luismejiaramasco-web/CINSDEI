<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PaymentDueReminder extends Notification
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function __construct(
        public array $items,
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
            'count' => count($this->items),
            'url' => url('/agenda'),
            'is_test' => $this->isTest,
        ];
    }

    public function toWebPush(object $notifiable, mixed $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->buildTitle())
            ->icon('/logo.png')
            ->badge('/logo.png')
            ->body($this->buildBody())
            ->tag($this->isTest ? 'cinsdei-test-push' : 'cinsdei-payment-reminders')
            ->options(['TTL' => 43200])
            ->data([
                'url' => url('/agenda'),
                'renotify' => true,
            ]);
    }

    private function buildTitle(): string
    {
        if ($this->isTest) {
            return 'CINSDEI: Notificaciones PWA activas';
        }

        $todayCount = count(array_filter($this->items, fn (array $i) => (int) ($i['days_left'] ?? 0) === 0));
        $upcomingCount = count($this->items) - $todayCount;

        if ($todayCount > 0 && $upcomingCount > 0) {
            return "Pagos: {$todayCount} hoy y {$upcomingCount} próximos";
        }
        if ($todayCount > 0) {
            return $todayCount === 1 ? 'Alerta: 1 pago vence HOY' : "Alerta: {$todayCount} pagos vencen HOY";
        }

        $total = count($this->items);
        return $total === 1
            ? 'Recordatorio: 1 pago próximo (7 días)'
            : "Recordatorio: {$total} pagos próximos (7 días)";
    }

    private function buildBody(): string
    {
        if ($this->isTest && empty($this->items)) {
            return 'Tus recordatorios de fechas límite de pago llegarán en este dispositivo.';
        }

        $lines = [];
        foreach (array_slice($this->items, 0, 4) as $item) {
            $days = (int) ($item['days_left'] ?? 0);
            $when = $days === 0 ? 'HOY' : ($days === 1 ? 'Mañana' : "En {$days}d");
            $amount = isset($item['amount']) && $item['amount'] !== null && (float) $item['amount'] > 0
                ? ' ($' . number_format((float) $item['amount'], 0) . ')'
                : '';
            $lines[] = "{$when}: {$item['afiliado']} - {$item['label']}{$amount}";
        }

        $extra = count($this->items) - count($lines);
        if ($extra > 0) {
            $lines[] = "+{$extra} pagos más en Agenda";
        }

        return implode("\n", $lines);
    }
}
