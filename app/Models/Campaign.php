<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'image', 'starts_on', 'ends_on', 'transport', 'status', 'days', 'from_time', 'to_time'];
    protected $casts = ['days' => 'array'];

    public function screens()
    {
        return $this->belongsToMany(Screen::class);
    }

    public function scopeForUser($query, User $user)
    {
        return $user->is_admin ? $query : $query->where('user_id', $user->id);
    }

    public function mediaUrl(): string
    {
        return str_starts_with($this->image, 'demo/') ? asset($this->image) : route('media', $this);
    }
}