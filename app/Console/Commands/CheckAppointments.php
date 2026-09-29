<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Carbon\Carbon;

class CheckAppointments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check upcoming appointments and send reminders';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = now();

        // 1. Notificación de los 5 días antes, diario
        $fiveDaysFromNow = now()->addDays(5);
        $dailyAppointments = Appointment::where('start_time', '>', $now)
            ->where('start_time', '<=', $fiveDaysFromNow)
            ->where(function($query) {
                $query->whereNull('last_daily_notification_at')
                      ->orWhereDate('last_daily_notification_at', '<', now()->toDateString());
            })
            ->get();

        foreach ($dailyAppointments as $appointment) {
            if ($appointment->creator) {
                $appointment->creator->notify(new AppointmentReminder($appointment));
            }
            if ($appointment->assignedUser && $appointment->assignedUser->id !== $appointment->creator->id) {
                $appointment->assignedUser->notify(new AppointmentReminder($appointment));
            }
            $appointment->last_daily_notification_at = now()->toDateString();
            $appointment->save();
        }

        // 2. Notificación 10 minutos antes
        $tenMinsFromNow = now()->addMinutes(10);
        $soonAppointments = Appointment::where('start_time', '>', $now)
            ->where('start_time', '<=', $tenMinsFromNow)
            ->where('is_notified_10m', false)
            ->get();

        foreach ($soonAppointments as $appointment) {
            if ($appointment->creator) {
                $appointment->creator->notify(new AppointmentReminder($appointment));
            }
            if ($appointment->assignedUser && $appointment->assignedUser->id !== $appointment->creator->id) {
                $appointment->assignedUser->notify(new AppointmentReminder($appointment));
            }
            $appointment->is_notified_10m = true;
            $appointment->save();
        }

        $this->info('Daily and 10-min appointment notifications sent if any.');
    }
}
