<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $fillable = [
        'ticket_code', 'user_id', 'facility_id', 'category',
        'title', 'description', 'photo_path', 'priority', 'status', 'client_ref'
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function facility() { return $this->belongsTo(Facility::class); }
    public function logs() { return $this->hasMany(ComplaintLog::class); }
}