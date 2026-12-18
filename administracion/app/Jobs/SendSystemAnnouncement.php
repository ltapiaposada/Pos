<?php

namespace App\Jobs;

use App\Mail\SystemAnnouncementEmail;
use App\Models\SystemAnnouncement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendSystemAnnouncement implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public SystemAnnouncement $announcement) {}

    public function handle(): void
    {
        $announcement = $this->announcement->fresh();
        if (! $announcement || ! in_array($announcement->status, ['queued', 'failed'], true)) {
            return;
        }

        $announcement->update(['status' => 'sending', 'sent_count' => 0, 'failed_count' => 0, 'last_error' => null]);

        $sent = 0;
        $failed = 0;
        $lastError = null;

        foreach ($announcement->recipients ?? [] as $recipient) {
            try {
                Mail::to($recipient['email'], $recipient['name'] ?? null)
                    ->send(SystemAnnouncementEmail::fromAnnouncement($announcement, $recipient));
                $sent++;
            } catch (Throwable $exception) {
                $failed++;
                $lastError = Str::limit($recipient['email'].': '.$exception->getMessage(), 1000);
                Log::warning('No se pudo enviar la novedad del sistema.', ['announcement_id' => $announcement->id, 'error' => $lastError]);
            }
        }

        $announcement->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
            'last_error' => $lastError,
            'status' => match (true) {
                $failed === 0 => 'sent',
                $sent === 0 => 'failed',
                default => 'partial',
            },
            'completed_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $this->announcement->update([
            'status' => 'failed',
            'last_error' => Str::limit($exception->getMessage(), 1000),
            'completed_at' => now(),
        ]);
    }
}
