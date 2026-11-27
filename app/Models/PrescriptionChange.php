<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A clinic prescription corrected by the pharmacy. The examining doctor sees it
 * as a notification until they open the medical record.
 */
class PrescriptionChange extends Model
{
    protected $fillable = ['medical_record_id', 'doctor_id', 'reason', 'before', 'after'];

    protected $casts = [
        'before' => 'array',
        'after' => 'array',
        'read_at' => 'datetime',
    ];

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /** Unread changes for the doctor linked to this login */
    public static function unreadFor(?User $user)
    {
        return static::query()
            ->when(! $user?->doctor_id, fn ($q) => $q->whereRaw('1 = 0'))
            ->where('doctor_id', $user?->doctor_id)
            ->unread();
    }
}
