<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    use HasFactory;

    protected $fillable = [ 'name', 'code', 'description', 'is_active' ];

    protected function casts(): array
    {
        return [ 'is_active' => 'boolean' ];
    }

    public function queues()
    {
        return $this->hasMany(Queue::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
