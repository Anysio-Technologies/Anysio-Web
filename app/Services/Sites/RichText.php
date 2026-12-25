<?php

namespace App\Services\Sites;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Cleans rich text (about_html) to a small safe set of tags before it is saved. */
class RichText
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $this->sanitizer = new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowElement('p')->allowElement('br')->allowElement('strong')->allowElement('em')
            ->allowElement('b')->allowElement('i')->allowElement('ul')->allowElement('ol')->allowElement('li')
            ->allowElement('h3')->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'mailto', 'tel'])
            ->forceAttribute('a', 'rel', 'noopener nofollow')
            ->withMaxInputLength(20000));
    }

    public function clean(string $html): string
    {
        return trim($this->sanitizer->sanitize($html));
    }

    /** Plain text the editor shows (paragraphs as blank-line separated text). */
    public static function toPlain(string $html): string
    {
        $text = preg_replace(['#</p>\s*<p[^>]*>#i', '#<br\s*/?>\R?#i'], ["\n\n", "\n"], $html);

        return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** Paragraphs typed in a plain text box become escaped <p> blocks. */
    public static function fromPlain(string $text): string
    {
        $paragraphs = preg_split("/\R{2,}/", trim($text)) ?: [];

        return implode('', array_map(
            fn (string $p) => '<p>'.nl2br(e(trim($p)), false).'</p>',
            array_filter($paragraphs, fn ($p) => trim($p) !== '')
        ));
    }
}
