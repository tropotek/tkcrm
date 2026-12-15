<?php

namespace Tests\Unit;

use App\Support\HtmlText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlTextTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function html(): array
    {
        return [
            'paragraphs and line breaks' => ['<p>Pays on time.</p><p>Ring Kim<br />first.</p>', "Pays on time.\n\nRing Kim\nfirst."],
            'entities and hard spaces' => ['<p>Fish &amp; chips&nbsp;&lt;3 &quot;yum&quot;</p>', 'Fish & chips <3 "yum"'],
            'inline markup goes' => ['<p><strong>Note:</strong> <em>the</em> <span style="color: red">gate</span> code</p>', 'Note: the gate code'],
            'a list' => ["<p>Steps:</p>\n<ul>\n<li>Back up</li>\n<li>Upgrade</li>\n</ul>\n<p>Done</p>", "Steps:\n\n- Back up\n- Upgrade\n\nDone"],
            'a link keeps its address' => ['<p>See <a href="https://example.com/doc">the doc</a> or <a href="https://example.com">https://example.com</a></p>', 'See the doc (https://example.com/doc) or https://example.com'],
            'tinymce line endings and padding' => ["<p>One</p>\r\n<p>&nbsp;</p>\r\n<p>  Two  </p>\r\n<div>Three</div>", "One\n\nTwo\n\nThree"],
            'headings and tables' => ['<h3>Access</h3><table><tr><td>User</td><td>admin</td></tr><tr><td>Port</td><td>22</td></tr></table>', "Access\n\nUser admin\nPort 22"],
            'nothing left' => ['<p>&nbsp;</p>', ''],
        ];
    }

    #[DataProvider('html')]
    public function test_html_becomes_plain_text(string $html, string $text): void
    {
        $this->assertSame($text, HtmlText::toPlain($html));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function plain(): array
    {
        return [
            'lines' => ["Pays on time.\nRing Kim first."],
            'signs that are not tags' => ['Load < 5% & uptime > 99.9% <- good'],
            'an email in brackets' => ['Kim <kim@example.com>'],
            'an entity typed as text' => ['Write &amp; to get &'],
        ];
    }

    #[DataProvider('plain')]
    public function test_plain_text_is_left_as_it_is(string $text): void
    {
        $this->assertFalse(HtmlText::isHtml($text));
        $this->assertSame($text, HtmlText::toPlain($text));
    }
}
