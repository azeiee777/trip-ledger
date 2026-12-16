<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon', 'color', 'is_personal'];

    protected $casts = ['is_personal' => 'boolean'];

    /** Seeded icon names that differ from the interface icon set. */
    private const ICONS = [
        'road' => 'route',
        'bed' => 'bed-double',
        'parking' => 'circle-parking',
        'zap' => 'cigarette',
        'more-horizontal' => 'tag',
        'heart' => 'heart-pulse',
        'user' => 'user-round',
    ];

    public function getIconNameAttribute(): string
    {
        return self::ICONS[$this->icon] ?? $this->icon;
    }
}
