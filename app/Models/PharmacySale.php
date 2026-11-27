<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Resep luar (patient brings a prescription from another doctor/facility) or
 * penjualan obat generik (over the counter). The money and item lines live in the
 * linked Payment, so receipts, refunds and revenue reports work as for visits.
 */
class PharmacySale extends Model
{
    use Auditable;

    public const TYPES = [
        'external' => 'Resep Luar',
        'generic' => 'Penjualan Obat Generik',
    ];

    protected $fillable = [
        'type',
        'buyer_name',
        'buyer_phone',
        'prescriber_name',
        'prescriber_facility',
        'prescription_number',
        'prescription_date',
        'notes',
    ];

    protected $casts = [
        'prescription_date' => 'date',
    ];

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
