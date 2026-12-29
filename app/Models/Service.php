<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prestation : coupe, barbe, brushing, coloration… */
class Service extends Model
{
    protected $fillable = ['name', 'duration', 'price', 'active', 'position'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'duration' => 'integer', 'price' => 'integer', 'position' => 'integer'];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /** « 1 h 30 », « 45 min ». */
    public function durationLabel(): string
    {
        return self::minutes($this->duration);
    }

    public static function minutes(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        if ($h === 0) {
            return __(':m min', ['m' => $m]);
        }

        return $m ? __(':h h :m', ['h' => $h, 'm' => str_pad((string) $m, 2, '0', STR_PAD_LEFT)]) : __(':h h', ['h' => $h]);
    }
}
