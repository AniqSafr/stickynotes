<?php

namespace Tests\Unit;

use App\Services\TiptapRenderer;
use Tests\TestCase;

/**
 * Extends Tests\TestCase rather than PHPUnit's TestCase because the renderer
 * uses the e() and collect() helpers, which need the framework booted.
 * No database or factories are touched, so these stay fast.
 */
class TiptapRendererTest extends TestCase
{
    private TiptapRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->renderer = new TiptapRenderer;
    }

    /** Build a doc wrapper around the given nodes. */
    private function doc(array ...$nodes): array
    {
        return ['type' => 'doc', 'content' => $nodes];
    }

    /** Build a paragraph containing a single text node. */
    private function paragraph(string $text, array $marks = []): array
    {
        return [
            'type' => 'paragraph',
            'content' => [array_filter([
                'type' => 'text',
                'text' => $text,
                'marks' => $marks,
            ])],
        ];
    }

    // ---------------------------------------------------------------
    // Regression guard for the bug this class was extracted to fix
    // ---------------------------------------------------------------

    public function test_it_can_render_many_times_without_redeclaring_anything(): void
    {
        // The old implementation declared a named function in a Blade @php block,
        // so the second note card on a page fataled with "Cannot redeclare
        // renderTiptapNode()". Rendering repeatedly must simply work.
        $doc = $this->doc($this->paragraph('Hello'));

        $first = $this->renderer->toHtml($doc);
        $second = $this->renderer->toHtml($doc);
        $third = (new TiptapRenderer)->toHtml($doc);

        $this->assertSame('<p>Hello</p>', $first);
        $this->assertSame($first, $second);
        $this->assertSame($first, $third);
    }

    // ---------------------------------------------------------------
    // Empty / malformed input
    // ---------------------------------------------------------------

    public function test_it_returns_empty_string_for_null_content(): void
    {
        $this->assertSame('', $this->renderer->toHtml(null));
    }

    public function test_it_returns_empty_string_for_empty_document(): void
    {
        $this->assertSame('', $this->renderer->toHtml([]));
        $this->assertSame('', $this->renderer->toHtml(['type' => 'doc', 'content' => []]));
    }

    public function test_it_ignores_nodes_without_a_type(): void
    {
        $this->assertSame('', $this->renderer->toHtml($this->doc(['text' => 'orphan'])));
    }

    public function test_it_stops_recursing_past_the_depth_cap(): void
    {
        // Nest blockquotes far deeper than MAX_DEPTH (20). Without the cap this
        // would keep recursing; with it, rendering completes and simply truncates.
        $node = $this->paragraph('deep');

        for ($i = 0; $i < 60; $i++) {
            $node = ['type' => 'blockquote', 'content' => [$node]];
        }

        $html = $this->renderer->toHtml($this->doc($node));

        $this->assertStringStartsWith('<blockquote', $html);
        $this->assertStringNotContainsString('deep', $html);
    }

    // ---------------------------------------------------------------
    // Escaping
    // ---------------------------------------------------------------

    public function test_it_escapes_html_in_text_nodes(): void
    {
        $html = $this->renderer->toHtml($this->doc($this->paragraph('<script>alert(1)</script>')));

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    // ---------------------------------------------------------------
    // Marks
    // ---------------------------------------------------------------

    public function test_it_renders_bold_and_italic_marks(): void
    {
        $bold = $this->renderer->toHtml($this->doc($this->paragraph('B', [['type' => 'bold']])));
        $italic = $this->renderer->toHtml($this->doc($this->paragraph('I', [['type' => 'italic']])));

        $this->assertSame('<p><strong>B</strong></p>', $bold);
        $this->assertSame('<p><em>I</em></p>', $italic);
    }

    public function test_it_renders_strike_underline_and_code_marks(): void
    {
        $strike = $this->renderer->toHtml($this->doc($this->paragraph('S', [['type' => 'strike']])));
        $underline = $this->renderer->toHtml($this->doc($this->paragraph('U', [['type' => 'underline']])));
        $code = $this->renderer->toHtml($this->doc($this->paragraph('C', [['type' => 'code']])));

        $this->assertSame('<p><s>S</s></p>', $strike);
        $this->assertSame('<p><u>U</u></p>', $underline);
        $this->assertStringContainsString('<code', $code);
        $this->assertStringContainsString('>C</code>', $code);
    }

    public function test_it_nests_multiple_marks_on_one_text_node(): void
    {
        $html = $this->renderer->toHtml($this->doc($this->paragraph('x', [
            ['type' => 'bold'],
            ['type' => 'italic'],
        ])));

        $this->assertSame('<p><em><strong>x</strong></em></p>', $html);
    }

    public function test_it_ignores_unknown_marks_but_keeps_the_text(): void
    {
        $html = $this->renderer->toHtml($this->doc($this->paragraph('plain', [['type' => 'highlight']])));

        $this->assertSame('<p>plain</p>', $html);
    }

    // ---------------------------------------------------------------
    // Lists — classes must stay in sync with resources/js/editor.js
    // ---------------------------------------------------------------

    public function test_it_renders_a_bullet_list(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'bulletList',
            'content' => [['type' => 'listItem', 'content' => [$this->paragraph('one')]]],
        ]));

        $this->assertSame("<ul class='list-disc pl-5'><li><p>one</p></li></ul>", $html);
    }

    public function test_it_renders_an_ordered_list(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'orderedList',
            'content' => [['type' => 'listItem', 'content' => [$this->paragraph('one')]]],
        ]));

        $this->assertSame("<ol class='list-decimal pl-5'><li><p>one</p></li></ol>", $html);
    }

    // ---------------------------------------------------------------
    // Checklists
    // ---------------------------------------------------------------

    public function test_it_renders_an_unchecked_task_item_as_an_empty_box(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'taskList',
            'content' => [[
                'type' => 'taskItem',
                'attrs' => ['checked' => false],
                'content' => [$this->paragraph('todo')],
            ]],
        ]));

        $this->assertStringContainsString('border border-gray-400 rounded-sm', $html);
        $this->assertStringNotContainsString('<svg', $html);
        $this->assertStringNotContainsString('line-through', $html);
    }

    public function test_it_renders_a_checked_task_item_with_an_icon_and_strikethrough(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'taskList',
            'content' => [[
                'type' => 'taskItem',
                'attrs' => ['checked' => true],
                'content' => [$this->paragraph('done')],
            ]],
        ]));

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('line-through', $html);
    }

    // ---------------------------------------------------------------
    // Node types added alongside the extraction
    // ---------------------------------------------------------------

    public function test_it_renders_a_hard_break(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'paragraph',
            'content' => [
                ['type' => 'text', 'text' => 'a'],
                ['type' => 'hardBreak'],
                ['type' => 'text', 'text' => 'b'],
            ],
        ]));

        $this->assertSame('<p>a<br>b</p>', $html);
    }

    public function test_it_renders_a_blockquote(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'blockquote',
            'content' => [$this->paragraph('quoted')],
        ]));

        $this->assertStringContainsString('<blockquote', $html);
        $this->assertStringContainsString('<p>quoted</p>', $html);
    }

    public function test_it_renders_a_code_block(): void
    {
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'codeBlock',
            'content' => [['type' => 'text', 'text' => '$x = 1;']],
        ]));

        $this->assertStringContainsString('<pre', $html);
        $this->assertStringContainsString('<code>$x = 1;</code>', $html);
    }

    public function test_it_renders_a_horizontal_rule(): void
    {
        $html = $this->renderer->toHtml($this->doc(['type' => 'horizontalRule']));

        $this->assertStringContainsString('<hr', $html);
    }

    public function test_it_falls_back_to_rendering_children_of_unknown_nodes(): void
    {
        // An unrecognised node type must never swallow its text.
        $html = $this->renderer->toHtml($this->doc([
            'type' => 'somethingNew',
            'content' => [$this->paragraph('still here')],
        ]));

        $this->assertSame('<p>still here</p>', $html);
    }
}
