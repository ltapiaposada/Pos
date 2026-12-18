<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\EmailHtml;

class SystemAnnouncement extends Model
{
    public const STATUSES = ['queued', 'sending', 'sent', 'partial', 'failed'];

    protected $fillable = ['subject', 'body', 'service_slugs', 'recipients', 'recipients_count', 'sent_count', 'failed_count', 'status', 'last_error', 'created_by', 'completed_at'];

    protected function casts(): array
    {
        return [
            'service_slugs' => 'array',
            'recipients' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetsAllServices(): bool
    {
        return empty($this->service_slugs);
    }

    public function bodyHtml(): string
    {
        return EmailHtml::sanitize($this->body);
    }
}
