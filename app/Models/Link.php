<?php

namespace App\Models;

use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string $code
 * @property string $long_url
 * @property bool $is_custom
 * @property bool $is_active
 * @property string|null $delete_token_hash
 * @property Carbon $expires_at
 * @property Carbon $purge_at
 * @property Carbon $created_at
 * @property-read Stat|null $stat
 */
#[Table(key: 'code', keyType: 'string', incrementing: false)]
#[Fillable(['code', 'long_url', 'is_custom', 'is_active', 'delete_token_hash', 'expires_at', 'purge_at'])]
#[Hidden(['delete_token_hash'])]
class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    /**
     * The links table has no updated_at column.
     */
    public const UPDATED_AT = null;

    /**
     * Length of generated short codes.
     */
    public const CODE_LENGTH = 7;

    /**
     * Alphabet used to encode generated short codes.
     */
    private const ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * Odd multiplier (about 0.618 * 62^7) not divisible by 31, so it is invertible modulo 62^7.
     */
    private const SCRAMBLE_MULTIPLIER = 2176477521739;

    /**
     * Offset added after scrambling so low sequence values do not map to low codes.
     */
    private const SCRAMBLE_OFFSET = 1234567890123;

    /**
     * Reserve the next sequence value and return an unused short code for it.
     */
    public static function generateCode(): string
    {
        do {
            $code = static::encodeSequenceValue(IdSequence::nextValue('links'));
        } while (static::query()->whereKey($code)->exists());

        return $code;
    }

    /**
     * Encode a sequence value as a fixed-length, non-sequential base62 code.
     *
     * The value goes through an affine map modulo 62^7, which is a bijection,
     * so every sequence value maps to a distinct code without lookups.
     */
    public static function encodeSequenceValue(int $sequenceValue): string
    {
        $modulus = 62 ** self::CODE_LENGTH;

        if ($sequenceValue < 0 || $sequenceValue >= $modulus) {
            throw new \OverflowException('Short code sequence exhausted.');
        }

        $splitFactor = 1 << 21;
        $highPart = intdiv($sequenceValue, $splitFactor) * self::SCRAMBLE_MULTIPLIER % $modulus * $splitFactor % $modulus;
        $lowPart = $sequenceValue % $splitFactor * self::SCRAMBLE_MULTIPLIER % $modulus;
        $scrambled = ($highPart + $lowPart + self::SCRAMBLE_OFFSET) % $modulus;

        $code = '';

        for ($position = 0; $position < self::CODE_LENGTH; $position++) {
            $code = self::ALPHABET[$scrambled % 62].$code;
            $scrambled = intdiv($scrambled, 62);
        }

        return $code;
    }

    /**
     * Create a plain-text delete token for the given short code.
     *
     * The code is kept in front of the random part so a token alone is enough
     * to find its link. 32 random characters keep the whole token within
     * bcrypt's 72-byte input limit even for the longest alias.
     */
    public static function newDeleteToken(string $code): string
    {
        return $code.'.'.Str::random(32);
    }

    /**
     * Determine whether the link is active and not yet expired.
     */
    public function isAvailable(): bool
    {
        return $this->is_active && $this->expires_at->isFuture();
    }

    /**
     * Deactivate the link and schedule it for immediate purging.
     */
    public function deactivate(): void
    {
        $this->fill(['is_active' => false, 'purge_at' => now()])->save();
    }

    /**
     * Get the click statistics for the link.
     *
     * @return HasOne<Stat, $this>
     */
    public function stat(): HasOne
    {
        return $this->hasOne(Stat::class, 'code', 'code');
    }

    /**
     * Get the idempotency keys that produced this link.
     *
     * @return HasMany<IdempotencyKey, $this>
     */
    public function idempotencyKeys(): HasMany
    {
        return $this->hasMany(IdempotencyKey::class, 'link_code', 'code');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'purge_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
