<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property string $name
 * @property int $next_id
 */
#[Table(name: 'id_sequence', key: 'name', keyType: 'string', incrementing: false, timestamps: false)]
#[Fillable(['name', 'next_id'])]
class IdSequence extends Model
{
    /**
     * Atomically reserve and return the next value of the named sequence.
     */
    public static function nextValue(string $name): int
    {
        static::query()->insertOrIgnore(['name' => $name, 'next_id' => 1]);

        return DB::transaction(function () use ($name): int {
            static::query()->whereKey($name)->increment('next_id');

            return (int) static::query()->whereKey($name)->value('next_id') - 1;
        });
    }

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
