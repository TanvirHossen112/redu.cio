<?php

namespace App\Http\Resources;

use App\Models\Link;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Link
 */
class LinkResource extends JsonResource
{
    /**
     * Plain-text delete token, only present in the creation response.
     */
    private ?string $deleteToken = null;

    /**
     * Include the plain-text delete token in the response.
     */
    public function withDeleteToken(string $deleteToken): static
    {
        $this->deleteToken = $deleteToken;

        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'short_url' => route('links.redirect', $this->code),
            'long_url' => $this->long_url,
            'is_custom' => $this->is_custom,
            'is_active' => $this->is_active,
            'is_expired' => $this->expires_at->isPast(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'clicks' => $this->whenLoaded('stat', fn (): int => $this->stat->clicks ?? 0),
            'last_click_at' => $this->whenLoaded('stat', fn (): ?string => $this->stat?->last_click_at?->toIso8601String()),
            'delete_token' => $this->when($this->deleteToken !== null, fn (): ?string => $this->deleteToken),
        ];
    }
}
