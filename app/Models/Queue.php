<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Queue extends Model
{
    use HasFactory;

    const STATUS_WAITING = 'waiting';
    const STATUS_CALLED = 'called';
    const STATUS_SERVING = 'serving';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_NO_SHOW = 'no_show';

    protected $fillable = [
        'queue_number',
        'service_category_id',
        'counter_id',
        'customer_name',
        'customer_phone',
        'status',
        'priority',
        'called_at',
        'served_at',
        'completed_at',
        'cancelled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'called_at' => 'datetime',
            'served_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function counter()
    {
        return $this->belongsTo(Counter::class);
    }

    public function logs()
    {
        return $this->hasMany(QueueLog::class);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeWaiting($query)
    {
        return $query->where('status', self::STATUS_WAITING);
    }

    public function scopeCalled($query)
    {
        return $query->where('status', self::STATUS_CALLED);
    }

    public function scopeServing($query)
    {
        return $query->where('status', self::STATUS_SERVING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeOrderByPriority($query)
    {
        return $query->orderByDesc('priority')->orderBy('created_at');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING   => 'Menunggu',
            self::STATUS_CALLED    => 'Dipanggil',
            self::STATUS_SERVING   => 'Dilayani',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_NO_SHOW   => 'Tidak Hadir',
            default                => $this->status,
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING   => 'bg-warning',
            self::STATUS_CALLED    => 'bg-info',
            self::STATUS_SERVING   => 'bg-primary',
            self::STATUS_COMPLETED => 'bg-success',
            self::STATUS_CANCELLED => 'bg-danger',
            self::STATUS_NO_SHOW   => 'bg-secondary',
            default                => 'bg-secondary',
        };
    }

    public static function generateQueueNumber($serviceCategoryId = null): string
    {
        $prefix = 'A';

        if ($serviceCategoryId) {
            $category = ServiceCategory::find($serviceCategoryId);
            $prefix = $category?->code ?? 'A';
        }

        $count = self::today()
            ->when($serviceCategoryId, fn($q) => $q->where('service_category_id', $serviceCategoryId))
            ->count();

        return $prefix . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }
}
