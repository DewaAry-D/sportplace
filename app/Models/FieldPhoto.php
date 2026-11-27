<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;

class FieldPhoto extends Model
{
    public $timestamps = false;

    protected $table = 'field_photo'; // Di SQL kamu namanya tunggal (photo), bukan photos

    protected $fillable = [
        'field_id', 'foto_url', 'is_primary',
    ];

    public function field()
    {
        return $this->belongsTo(Field::class, 'field_id');
    }

    /**
     * Mengembalikan URL absolut yang valid untuk foto lapangan.
     */
    public function getUrlAttribute(): string
    {
        $fallback = asset('images/courts/futsal.jpg');

        return Media::url($this->foto_url, $fallback) ?? $fallback;
    }
}
