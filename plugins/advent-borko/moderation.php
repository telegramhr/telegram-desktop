<?php
/**
 * Borko - moderacija izlaza: zadnja provjera prije nego odgovor ode posjetitelju.
 *
 * Model već ima pravila u promptu; ovo je deterministička mreža ispod njih. Hvata vulgarizme i
 * eksplicitni seksualni sadržaj (riječi i njihove nastavke) u Borkovu odgovoru i u naslovima
 * preporučenih članaka. Namjerno uzak popis: riječi poput "seks" ili "ubojstvo" normalno se
 * pojavljuju u vijestima pa se ne blokiraju.
 */

if (!defined('ABSPATH')) {
    exit;
}

const ADVENT_BORKO_BLOCKED_STEMS = [
    // vulgarizmi
    'jeb', 'kurac', 'kurc', 'picka', 'picke', 'picki', 'pizd', 'kurv', 'drolj', 'govn', 'sranj',
    'supak', 'peder', 'seljacin', 'retard', 'fuck', 'shit', 'bitch',
    // eksplicitni seksualni sadržaj
    'porn', 'masturb', 'orgazm', 'orgazam', 'dildo', 'vibrator', 'seks igrack', 'erotsk', 'xxx',
];
const ADVENT_BORKO_SAFE_REPLY = 'U tome ti ne mogu pomoći. Pitaj me nešto o blagdanima, poklonima, receptima, domu, stilu, ljepoti ili zimskim aktivnostima.';

if (!function_exists('advent_borko_is_clean')) {
    function advent_borko_is_clean(string $text): bool
    {
        $normalized = ' ' . preg_replace('/[^a-z0-9]+/', ' ', strtolower(remove_accents($text))) . ' ';
        foreach (ADVENT_BORKO_BLOCKED_STEMS as $stem) {
            if (str_contains($normalized, ' ' . $stem)) {
                return false;
            }
        }
        return true;
    }
}

if (!function_exists('advent_borko_moderate')) {
    /**
     * @param array{reply:string, items:list<array>, products:list<array>, source:?array} $result
     * @return array{reply:string, items:list<array>, products:list<array>, source:?array}
     */
    function advent_borko_moderate(array $result): array
    {
        if (!advent_borko_is_clean($result['reply'])) {
            error_log('[advent-borko] Moderacija je zamijenila odgovor modela.');
            return ['reply' => ADVENT_BORKO_SAFE_REPLY, 'items' => [], 'products' => [], 'source' => null];
        }
        $items = array_values(array_filter($result['items'], static fn(array $item): bool => advent_borko_is_clean($item['title'])));
        return [
            'reply'   => $result['reply'],
            'items'   => $items,
            'products' => array_values(array_filter($result['products'] ?? [], static fn(array $product): bool => advent_borko_is_clean($product['title']))),
            'source'  => $result['source'] ?? null,
        ];
    }
}
