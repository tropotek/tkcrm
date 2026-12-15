<?php

namespace App\Support;

/**
 * Text written as HTML (tktask kept some fields from its editor that way) as the plain text tkcrm
 * stores: paragraphs as blank lines, line breaks kept, list items as "- " lines, a link's address
 * after its words, and every other tag gone. Text that holds no HTML tag is left exactly as it is.
 */
final class HtmlText
{
    /** The elements tktask's editor wrote. A "<" before anything else is text, as in "Kim <kim@example.com>". */
    private const TAG = '#</?(?:p|br|div|span|strong|b|em|i|u|s|strike|ul|ol|li|a|h[1-6]|table|thead|tbody|tfoot|tr|td|th|img|blockquote|pre|code|hr|font|sub|sup)\b[^>]*>#i';

    public static function isHtml(string $text): bool
    {
        return preg_match(self::TAG, $text) === 1;
    }

    public static function toPlain(string $html): string
    {
        if (! self::isHtml($html)) {
            return $html;
        }

        $text = preg_replace('#<(script|style)\b.*?</\1>#is', '', $html);
        // In HTML a line break in the source is only a space.
        $text = preg_replace('/\s+/', ' ', (string) $text);
        $text = preg_replace_callback('#<a\b[^>]*?href\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>#is', self::link(...), (string) $text);

        $text = preg_replace(
            ['#<br\b[^>]*>#i', '#<li\b[^>]*>#i', '#</li>#i', '#</?(ul|ol)\b[^>]*>#i', '#</tr>#i', '#</t[dh]>#i', '#<hr\b[^>]*>|</(p|div|h[1-6]|table|blockquote|pre)>#i'],
            ["\n", "\n- ", '', "\n\n", "\n", ' ', "\n\n"],
            (string) $text,
        );

        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{a0}", ' ', $text);

        // Tidy what the markup left: spaces in a row, spaces at either end of a line, and more than one blank line.
        $text = preg_replace(['/ {2,}/', '/^ +| +$/m', '/\n{3,}/'], [' ', '', "\n\n"], $text);

        return trim((string) $text);
    }

    /**
     * @param  array<int, string>  $match  the quote, the address and the link's own words
     */
    private static function link(array $match): string
    {
        $href = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = trim(html_entity_decode(strip_tags($match[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $words === '' || $words === $href ? e($href) : $match[3].' ('.e($href).')';
    }
}
