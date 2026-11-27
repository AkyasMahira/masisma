<?php

namespace App\Support;

/**
 * Penyaring HTML dari editor (Summernote dll.): hanya tag format teks yang lolos,
 * atribut on*, style berbahaya, dan link javascript: dibuang.
 */
class HtmlAman
{
    private const TAG = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike', 'sub', 'sup', 'span', 'div',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'a', 'img', 'font',
    ];

    private const ATRIBUT = ['href', 'src', 'alt', 'title', 'colspan', 'rowspan', 'style', 'color', 'class', 'target', 'width', 'height'];

    public static function bersihkan(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }
        // Teks biasa tanpa tag: cukup di-escape
        if (strpos($html, '<') === false) {
            return nl2br(e($html), false);
        }

        $dom = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__akar">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $akar = $dom->getElementById('__akar');
        if (!$akar) {
            return e(strip_tags($html));
        }
        self::saring($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }
        return $hasil;
    }

    private static function saring(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $anak) {
            if ($anak instanceof \DOMElement) {
                $tag = strtolower($anak->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'svg', 'math', 'template', 'base'], true)) {
                    $node->removeChild($anak);
                    continue;
                }
                if (!in_array($tag, self::TAG, true)) {
                    // Tag tak dikenal: buang tagnya, isi teksnya tetap
                    self::saring($anak);
                    while ($anak->firstChild) {
                        $node->insertBefore($anak->firstChild, $anak);
                    }
                    $node->removeChild($anak);
                    continue;
                }
                foreach (iterator_to_array($anak->attributes) as $attr) {
                    $nama = strtolower($attr->name);
                    $nilai = trim(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($attr->value, ENT_QUOTES | ENT_HTML5)));
                    $buang = !in_array($nama, self::ATRIBUT, true);
                    if (!$buang && in_array($nama, ['href', 'src'], true)) {
                        $buang = !preg_match('~^(https?:|mailto:|/|#)~i', $nilai)
                            && !($nama === 'src' && preg_match('~^data:image/(png|jpe?g|gif|webp);base64,~i', $nilai));
                    }
                    if (!$buang && $nama === 'style') {
                        $buang = (bool) preg_match('~expression|url\s*\(|javascript:|@import|behavior~i', $nilai);
                    }
                    if ($buang) {
                        $anak->removeAttribute($attr->name);
                    }
                }
                if ($tag === 'a' && $anak->getAttribute('target') !== '') {
                    $anak->setAttribute('rel', 'noopener noreferrer');
                }
                self::saring($anak);
            } elseif ($anak instanceof \DOMComment || $anak instanceof \DOMProcessingInstruction) {
                $node->removeChild($anak);
            }
        }
    }
}
