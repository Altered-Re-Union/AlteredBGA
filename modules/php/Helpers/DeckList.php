<?php

namespace ALT\Helpers;

use ALT\Models\Card;

/**
 * A deck as a "quantity uid" list: the shape reported at end of game (register_game) and
 * stored in the game history by altered-bga-api, which the deck lock compares against.
 */
abstract class DeckList
{
  /**
   * "quantity uid\n" lines of a deck content (entries ['card' => Card|['properties' => [...]], 'n' => int]).
   * Uids are the game's own card identities (alt-art/KS/promo prints resolved to their card).
   */
  public static function toText($cards)
  {
    $deck = '';
    foreach ($cards ?? [] as $entry) {
      $card = $entry['card'] ?? null;
      $uid = $card instanceof Card ? $card->getUid() : ($card['properties']['uid'] ?? null);
      if ($uid !== null) {
        $deck .= "{$entry['n']} {$uid}\n";
      }
    }
    return $deck;
  }

  /**
   * SHA-256 (lowercase hex) of a "quantity uid" list, independent of line order and of a uid
   * spread over several lines: quantities summed per uid, uids sorted (byte order), then
   * "{quantity} {uid}\n" each. altered-bga-api computes the very same fingerprint
   * (DeckLockHandler.DeckListHash) over the stored list -- keep both in step.
   */
  public static function hash($text)
  {
    $quantities = [];
    foreach (explode("\n", $text) as $line) {
      $parts = explode(' ', trim($line), 2);
      if (count($parts) == 2 && ctype_digit($parts[0]) && (int) $parts[0] > 0 && trim($parts[1]) !== '') {
        $uid = trim($parts[1]);
        $quantities[$uid] = ($quantities[$uid] ?? 0) + (int) $parts[0];
      }
    }
    ksort($quantities, SORT_STRING);

    $canonical = '';
    foreach ($quantities as $uid => $n) {
      $canonical .= "{$n} {$uid}\n";
    }
    return hash('sha256', $canonical);
  }
}
