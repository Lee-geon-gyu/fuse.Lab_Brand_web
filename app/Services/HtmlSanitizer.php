<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * 관리자가 에디터로 쓴 본문 HTML 정화. 허용 목록에 있는 태그·속성만 남기고 나머지는 걷어낸다.
 * - script/style/iframe 등 위험 태그는 내용째 삭제, 모르는 태그는 껍데기만 벗기고 내용은 유지
 * - on* 속성, javascript:·data: 주소, 허용 외 style 은 삭제
 */
class HtmlSanitizer
{
    /** 허용 태그 => 허용 속성 */
    private const ALLOWED = [
        'p' => ['style'], 'br' => [], 'hr' => [], 'div' => ['style'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [], 'del' => [],
        'h2' => ['style'], 'h3' => ['style'], 'h4' => ['style'],
        'blockquote' => [], 'ul' => [], 'ol' => [], 'li' => [], 'code' => [], 'pre' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    /** 내용까지 통째로 지우는 태그 */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'noscript', 'template', 'svg', 'math', 'form', 'textarea', 'select', 'button', 'input', 'head', 'title'];

    public function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body><div id="sanitize-root">'.$html.'</div></body>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('sanitize-root');
        if (! $root) {
            return e(strip_tags($html));
        }

        $this->cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private function cleanChildren(DOMNode $parent): void
    {
        // 순회 중 노드가 바뀌므로 먼저 복사
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMElement) {
                $this->cleanElement($node);
            } elseif ($node->nodeType !== XML_TEXT_NODE) {
                // 주석·CDATA·처리 명령 등
                $parent->removeChild($node);
            }
        }
    }

    private function cleanElement(DOMElement $el): void
    {
        $name = strtolower($el->nodeName);

        if (in_array($name, self::DROP, true)) {
            $el->parentNode->removeChild($el);

            return;
        }

        $this->cleanChildren($el);

        if (! isset(self::ALLOWED[$name])) {
            // 모르는 태그: 껍데기만 벗김
            while ($el->firstChild) {
                $el->parentNode->insertBefore($el->firstChild, $el);
            }
            $el->parentNode->removeChild($el);

            return;
        }

        foreach (iterator_to_array($el->attributes) as $attr) {
            $attrName = strtolower($attr->nodeName);
            $value = trim($attr->nodeValue);
            $keep = in_array($attrName, self::ALLOWED[$name], true)
                && match ($attrName) {
                    'href', 'src' => $this->safeUrl($value),
                    'style' => $this->safeStyle($value),
                    'target' => in_array($value, ['_blank', '_self'], true),
                    'width', 'height' => ctype_digit($value),
                    default => true,
                };

            if (! $keep) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        if ($name === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener noreferrer');
        } elseif ($name === 'a') {
            $el->removeAttribute('target');
            $el->removeAttribute('rel');
        }

        if ($name === 'img' && ! $el->hasAttribute('src')) {
            $el->parentNode->removeChild($el);
        }
    }

    private function safeUrl(string $url): bool
    {
        // 제어문자·공백으로 감춘 스킴 우회를 막기 위해 걷어낸 뒤 판단
        $compact = preg_replace('/[\x00-\x20\x7F]+/', '', $url);
        if ($compact === '') {
            return false;
        }
        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $compact, $m)) {
            return in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true);
        }

        return true;
    }

    /** 정렬(text-align)만 허용 */
    private function safeStyle(string $style): bool
    {
        return (bool) preg_match('/^text-align\s*:\s*(left|center|right|justify)\s*;?$/i', $style);
    }
}
