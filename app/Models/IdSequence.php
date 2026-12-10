<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $name
 * @property int $next_id
 */
#[Table(name: 'id_sequence', key: 'name', keyType: 'string', incrementing: false, timestamps: false)]
#[Fillable(['name', 'next_id'])]
class IdSequence extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'next_id' => 'integer',
        ];
    }
}
