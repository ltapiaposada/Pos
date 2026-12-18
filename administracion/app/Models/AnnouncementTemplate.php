<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnouncementTemplate extends Model
{
    protected $fillable = ['name', 'subject', 'body', 'created_by', 'updated_by'];

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
