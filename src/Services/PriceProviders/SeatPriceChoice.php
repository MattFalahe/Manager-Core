<?php

namespace ManagerCore\Services\PriceProviders;

/**
 * The seat-prices providers picked for a plugin: the one its sell prices
 * come from and the one its buy prices come from.
 *
 * A seat-prices provider gives one price per item, already set to one side
 * of one market, so it takes two to fill both sides. With one picked, its
 * price stands on both.
 *
 * Wherever Manager Core keeps a provider's key, the choice is written as one:
 * "seat:9+8" sells through 9 and buys through 8, "seat:9" uses 9 for both.
 * Plain "seat" is no choice: it is the pair picked in Settings.
 */
final class SeatPriceChoice
{
    public const PREFIX = 'seat:';

    /** The provider column of the kept prices holds 16 characters. */
    public const KEY_MAX_LENGTH = 16;

    public function __construct(public readonly int $sellId, public readonly int $buyId)
    {
    }

    /** The choice an admin made in two dropdowns. No buy provider means the sell one fills both sides. */
    public static function of(?int $sellId, ?int $buyId): ?self
    {
        return $sellId !== null && $sellId > 0 ? new self($sellId, $buyId !== null && $buyId > 0 ? $buyId : $sellId) : null;
    }

    /** The choice a provider key carries, or null for any other provider. */
    public static function fromKey(string $provider): ?self
    {
        $provider = strtolower(trim($provider));

        return str_starts_with($provider, self::PREFIX) ? self::fromPair(substr($provider, strlen(self::PREFIX))) : null;
    }

    /** The choice Settings keeps, "9+8" or "9", or null when nothing usable is there. */
    public static function fromPair($pair): ?self
    {
        if (!is_scalar($pair) || !preg_match('/^([1-9]\d*)(?:\+([1-9]\d*))?$/', trim((string) $pair), $ids)) {
            return null;
        }

        return new self((int) $ids[1], (int) ($ids[2] ?? $ids[1]));
    }

    /** One provider on both sides. */
    public function isSingle(): bool
    {
        return $this->sellId === $this->buyId;
    }

    public function pair(): string
    {
        return $this->isSingle() ? (string) $this->sellId : "{$this->sellId}+{$this->buyId}";
    }

    public function key(): string
    {
        return self::PREFIX . $this->pair();
    }

    /** Whether the key fits where prices are kept under it. */
    public function fits(): bool
    {
        return strlen($this->key()) <= self::KEY_MAX_LENGTH;
    }
}
