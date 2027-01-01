<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DestroyLinkRequest;
use App\Http\Requests\StoreLinkRequest;
use App\Http\Resources\LinkResource;
use App\Models\IdempotencyKey;
use App\Models\Link;
use App\Models\Stat;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LinkController extends Controller
{
    /**
     * Shorten a URL.
     *
     * Sending an Idempotency-Key header makes retries safe: repeating the same
     * request with the same key returns the original link with a new delete token.
     */
    public function store(StoreLinkRequest $request): JsonResponse
    {
        $url = $request->string('url')->toString();
        $alias = $request->filled('alias') ? $request->string('alias')->toString() : null;
        $expiresInDays = $request->filled('expires_in_days') ? $request->integer('expires_in_days') : null;
        $expiresOn = $request->filled('expires_at') ? $request->string('expires_at')->toString() : null;
        $idempotencyKey = $request->filled('idempotency_key') ? $request->string('idempotency_key')->toString() : null;
        $requestHash = hash('sha256', (string) json_encode([
            'url' => $url,
            'alias' => $alias,
            'expires_in_days' => $expiresInDays,
            'expires_at' => $expiresOn,
        ]));

        if ($idempotencyKey !== null && ($replay = $this->replay($idempotencyKey, $requestHash)) !== null) {
            return $replay;
        }

        try {
            [$link, $deleteToken] = DB::transaction(
                fn (): array => $this->createLink($url, $alias, $this->expiryFor($expiresOn, $expiresInDays), $idempotencyKey, $requestHash),
            );
        } catch (UniqueConstraintViolationException $exception) {
            if ($idempotencyKey !== null && ($replay = $this->replay($idempotencyKey, $requestHash)) !== null) {
                return $replay;
            }

            if ($alias !== null) {
                throw ValidationException::withMessages(['alias' => __('validation.unique', ['attribute' => 'alias'])]);
            }

            throw $exception;
        }

        return LinkResource::make($link->load('stat'))
            ->withDeleteToken($deleteToken)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a short link and its click statistics.
     */
    public function show(Link $link): LinkResource
    {
        return LinkResource::make($link->load('stat'));
    }

    /**
     * Delete a short link using its delete token.
     */
    public function destroy(DestroyLinkRequest $request, Link $link): Response
    {
        abort_unless($link->is_active, Response::HTTP_GONE, 'This link was already deleted.');

        $link->deactivate();

        return response()->noContent();
    }

    /**
     * Create the link, its stats row and the idempotency record.
     *
     * @return array{0: Link, 1: string}
     */
    private function createLink(string $url, ?string $alias, CarbonInterface $expiresAt, ?string $idempotencyKey, string $requestHash): array
    {
        $code = $alias ?? Link::generateCode();
        $deleteToken = Link::newDeleteToken($code);

        $link = Link::create([
            'code' => $code,
            'long_url' => $url,
            'is_custom' => $alias !== null,
            'is_active' => true,
            'delete_token_hash' => Hash::make($deleteToken),
            'expires_at' => $expiresAt,
            'purge_at' => $expiresAt->addDays((int) config('shortener.purge_grace_days')),
        ]);

        Stat::create(['code' => $code, 'clicks' => 0]);

        if ($idempotencyKey !== null) {
            IdempotencyKey::query()->whereKey($idempotencyKey)
                ->where('expires_at', '<=', now())->delete();

            IdempotencyKey::create([
                'key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'link_code' => $code,
                'expires_at' => now()->addHours((int) config('shortener.idempotency_ttl_hours')),
            ]);
        }

        return [$link, $deleteToken];
    }

    /**
     * Resolve when a new link expires.
     *
     * A calendar date expires at the end of that day; otherwise the link lives
     * for the requested or default number of days.
     */
    private function expiryFor(?string $expiresOn, ?int $expiresInDays): CarbonInterface
    {
        if ($expiresOn !== null) {
            return Date::createFromFormat('Y-m-d', $expiresOn)->endOfDay();
        }

        return now()->addDays($expiresInDays ?? (int) config('shortener.default_ttl_days'));
    }

    /**
     * Return the original response for a repeated idempotent request, if any.
     */
    private function replay(string $idempotencyKey, string $requestHash): ?JsonResponse
    {
        $record = IdempotencyKey::query()
            ->whereKey($idempotencyKey)
            ->where('expires_at', '>', now())
            ->with('link.stat')
            ->first();

        if ($record === null || $record->link === null) {
            return null;
        }

        abort_unless(
            hash_equals($record->request_hash, $requestHash),
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'This Idempotency-Key was already used with a different request.',
        );

        $deleteToken = Link::newDeleteToken($record->link_code);
        $record->link->update(['delete_token_hash' => Hash::make($deleteToken)]);

        return LinkResource::make($record->link)
            ->withDeleteToken($deleteToken)
            ->response()
            ->setStatusCode(Response::HTTP_OK)
            ->header('Idempotent-Replayed', 'true');
    }
}
