<?php

namespace App\Services;

use App\Mail\CalendarEventMail;
use App\Models\CalendarEvent;
use App\Models\PhNotification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Notifikasi event kalender lewat semua channel: in-app (web & mobile API),
 * web push, dan email (jika user mengaktifkan "Notifikasi Email").
 */
class CalendarEventNotifier
{
    public function __construct(protected NotificationService $notifier) {}

    /** Undangan ke peserta baru (pembuat tidak ikut dinotifikasi). */
    public function invited(CalendarEvent $event, iterable $userIds): void
    {
        $when = $this->when($event);
        $this->dispatch(
            $event,
            $this->users($userIds, $event->creator_id),
            'calendar_event_invite',
            'Undangan Event',
            ($event->creator?->name ?? 'Seseorang') . " mengundang Anda ke \"{$event->title}\" pada {$when}.",
            'Undangan: ' . $event->title,
            'Anda diundang ke event',
            'Anda diundang ke event berikut:',
        );
    }

    /** Jadwal / detail event berubah, ke peserta lama (pembuat tidak ikut). */
    public function rescheduled(CalendarEvent $event, iterable $userIds): void
    {
        $when = $this->when($event);
        $this->dispatch(
            $event,
            $this->users($userIds, $event->creator_id),
            'calendar_event_updated',
            'Jadwal Event Berubah',
            "Event \"{$event->title}\" dijadwalkan ulang ke {$when}.",
            'Perubahan jadwal: ' . $event->title,
            'Jadwal event berubah',
            'jadwal event berikut telah diperbarui:',
        );
    }

    /** Event dihapus, ke peserta (pembuat tidak ikut). */
    public function cancelled(CalendarEvent $event, iterable $userIds): void
    {
        $when = $this->when($event);
        $this->dispatch(
            $event,
            $this->users($userIds, $event->creator_id),
            'calendar_event_cancelled',
            'Event Dibatalkan',
            "Event \"{$event->title}\" pada {$when} dibatalkan.",
            'Dibatalkan: ' . $event->title,
            'Event dibatalkan',
            'event berikut telah dibatalkan:',
            withUrl: false,
        );
    }

    /**
     * Pengingat sebelum event mulai, ke pembuat + peserta. Dedup per user, stage, event
     * dan waktu mulai — jadi kalau event dijadwalkan ulang, pengingat dikirim lagi.
     *
     * @return int jumlah user yang dikirimi
     */
    public function remind(CalendarEvent $event, string $stage, string $message): int
    {
        $event->loadMissing('creator', 'attendees');
        $startsAt = $event->start_time->toIso8601String();

        $recipients = $event->attendees->push($event->creator)->filter()
            ->unique('id')
            ->filter(fn (User $u) => $u->is_active)
            ->reject(fn (User $u) => PhNotification::where('user_id', $u->id)
                ->where('type', $stage)
                ->where('data->calendar_event_id', $event->id)
                ->where('data->starts_at', $startsAt)
                ->exists());

        $this->dispatch(
            $event,
            $recipients,
            $stage,
            'Pengingat Event',
            $message,
            'Pengingat: ' . $event->title . ' — ' . $event->start_time->format('H:i'),
            'Pengingat event',
            $message,
        );

        return $recipients->count();
    }

    protected function dispatch(
        CalendarEvent $event,
        Collection $users,
        string $type,
        string $title,
        string $message,
        string $mailSubject,
        string $mailHeading,
        string $mailIntro,
        bool $withUrl = true,
    ): void {
        if ($users->isEmpty()) {
            return;
        }

        $url = $withUrl ? url('/calendar') : null;
        $data = array_filter([
            'calendar_event_id' => $event->id,
            'starts_at'         => $event->start_time->toIso8601String(),
            'url'               => $url,
            'meet_link'         => $event->google_meet_link,
        ]);

        $mailEvent = [
            'title'       => $event->title,
            'when'        => $this->when($event, true),
            'category'    => $event->category ?? 'Meeting',
            'creator'     => $event->creator?->name ?? '-',
            'description' => $event->description,
            'meet_link'   => $event->google_meet_link,
            'url'         => $url,
        ];

        foreach ($users as $user) {
            try {
                // In-app (web + mobile API /notifications) + web push
                $this->notifier->send($user->id, $type, $title, $message, $data);
            } catch (\Throwable $e) {
                Log::warning("[CalendarEventNotifier] in-app gagal user {$user->id}: " . $e->getMessage());
            }

            if ($user->email && $user->email_notifications_enabled) {
                try {
                    Mail::to($user->email)->queue(new CalendarEventMail(
                        $mailSubject, $mailHeading, $user->name, $mailIntro, $mailEvent,
                    ));
                } catch (\Throwable $e) {
                    Log::warning("[CalendarEventNotifier] email gagal user {$user->id}: " . $e->getMessage());
                }
            }
        }
    }

    protected function users(iterable $userIds, ?int $excludeId): Collection
    {
        $ids = collect($userIds)->map(fn ($id) => (int) $id)->filter()->unique()
            ->reject(fn ($id) => $id === (int) $excludeId);

        return $ids->isEmpty()
            ? collect()
            : User::whereIn('id', $ids)->where('is_active', true)->get();
    }

    protected function when(CalendarEvent $event, bool $long = false): string
    {
        $start = $event->start_time->copy()->locale('id');
        $end   = $event->end_time->copy()->locale('id');

        $date = $long ? $start->isoFormat('dddd, D MMMM YYYY') : $start->isoFormat('D MMM YYYY');
        $time = $start->format('H:i') . ' – ' . ($start->isSameDay($end) ? $end->format('H:i') : $end->isoFormat('D MMM HH:mm'));

        return "{$date}, {$time}";
    }
}
