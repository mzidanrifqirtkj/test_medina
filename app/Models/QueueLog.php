<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QueueLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    const ACTION_CREATED = 'created';
    const ACTION_CALLED = 'called';
    const ACTION_SERVED = 'served';
    const ACTION_COMPLETED = 'completed';
    const ACTION_CANCELLED = 'cancelled';
    const ACTION_NO_SHOW = 'no_show';

    protected $fillable = [
        'queue_id',
        'admin_id',
        'action',
        'old_status',
        'new_status',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [ 'created_at' => 'datetime' ];
    }

    public function queue()
    {
        return $this->belongsTo(Queue::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            self::ACTION_CREATED   => 'Dibuat',
            self::ACTION_CALLED    => 'Dipanggil',
            self::ACTION_SERVED    => 'Dilayani',
            self::ACTION_COMPLETED => 'Selesai',
            self::ACTION_CANCELLED => 'Dibatalkan',
            self::ACTION_NO_SHOW   => 'Tidak Hadir',
            default                => $this->action,
        };
    }
}
