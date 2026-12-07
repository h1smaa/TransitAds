<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Screen extends Model
{
    protected $fillable = ['vehicle_id', 'code', 'token_hash', 'status', 'last_seen'];
    protected $casts = ['last_seen' => 'datetime'];
    protected $hidden = ['token_hash'];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class);
    }

    public function connected(): bool
    {
        return $this->status === 'online' && $this->last_seen?->gte(now()->subSeconds(60));
    }
}