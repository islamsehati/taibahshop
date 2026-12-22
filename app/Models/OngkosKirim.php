<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OngkosKirim extends Model
{
    protected $table = 'ongkos_kirims';

    protected $fillable = [
        'village_code',
        'village_name',
        'district_code',
        'district_name',
        'city_code',
        'city_name',
        'radius',
        'cost',
    ];

    protected $casts = [
        'radius' => 'float',
        'cost' => 'float',
    ];

    protected $appends = ['label'];

    /**
     * Label tampilan: "Kendal-Weleri-Nawangsari".
     */
    public function getLabelAttribute(): string
    {
        return trim(($this->city_name ?? '') . '-' . ($this->district_name ?? '') . '-' . ($this->village_name ?? ''), '-');
    }
}
