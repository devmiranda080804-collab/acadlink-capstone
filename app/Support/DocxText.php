<?php

namespace App\Support;

// Plain text of a Word (.docx) file, tables included: each paragraph is a line, and each
// table row is one line with its cells joined by " | ". Reading the XML directly keeps the
// tables that a paragraph-only reading drops — a TOS or OBTL keeps nearly everything that
// matters (topics, hours, items, Bloom's levels) in its tables.
class DocxText
{
    public static function extract(string $path): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return '';
        }
        $xml = $zip->getFromName('word/document.xml') ?: '';
        $zip->close();
        if ($xml === '') {
            return '';
        }

        // Keep the text a reader sees: tabs and line breaks become spaces/new lines.
        $xml = preg_replace('#<w:tab\b[^>]*/>#', ' ', $xml);
        $xml = preg_replace('#<w:(br|cr)\b[^>]*/>#', "\n", $xml);
        // Inside a cell, paragraphs join with a space; cells join with " | "; rows end a line.
        $xml = preg_replace_callback('#<w:tc\b.*?</w:tc>#s', function ($m) {
            $cell = preg_replace('#</w:p>#', ' ', $m[0]);
            return trim(html_entity_decode(strip_tags(preg_replace('#<w:t(?:\s[^>]*)?>#', '', $cell)), ENT_QUOTES | ENT_XML1)) . ' | ';
        }, $xml);
        $xml = preg_replace('#</w:tr>#', "\n", $xml);
        $xml = preg_replace('#</w:p>#', "\n", $xml);

        $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1);
        $lines = array_map(fn ($l) => trim(preg_replace('/[ \t]+/', ' ', rtrim(trim($l), '|'))), explode("\n", $text));

        return trim(implode("\n", array_filter($lines, fn ($l) => $l !== '')));
    }
}
