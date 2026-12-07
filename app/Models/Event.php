<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['message', 'level'];

    public static function record(string $message, string $level = 'info'): void
    {
        static::create(compact('message', 'level'));
    }
}