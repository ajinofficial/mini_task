<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
class Setting extends Model
{
    protected $fillable = ['key','value'];
    public static function values(): array { return Cache::remember('portfolio.settings', 3600, fn () => static::pluck('value','key')->all()); }
    protected static function booted(): void {
        static::saved(fn () => Cache::forget('portfolio.settings'));
        static::deleted(fn () => Cache::forget('portfolio.settings'));
    }
}
