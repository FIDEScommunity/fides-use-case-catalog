<?php
/**
 * Plain-text helpers for use case source text.
 *
 * Submitters type plain text with line breaks and "- " lists. Nothing here rewrites the words: the text is only
 * structured (paragraphs, real HTML lists) or cut at a sentence end. No new summaries are written.
 *
 * @package fides-use-case-catalog
 */

if (! defined('ABSPATH')) {
    exit;
}

if (! class_exists('Fides_Use_Case_Text')) {

    class Fides_Use_Case_Text {

        /** A bullet line: "- item", "• item", "* item", "– item". */
        private const BULLET = '/^\s*(?:[-•*–])\s+(\S.*)$/u';

        /** A numbered line: "1. item" or "1) item". */
        private const NUMBERED = '/^\s*(\d{1,2})[.)]\s+(\S.*)$/u';

        /** A step heading such as "(1) KYB - Legal Entity Identification". */
        private const STEP = '/^\s*\(\d{1,2}\)\s+\S/u';

        /**
         * Source text as blocks: paragraphs, bullet lists and numbered lists.
         *
         * A single line break inside a paragraph is a soft wrap and joins with a space. A line directly under a list
         * item that is not itself a list item continues that item. A blank line ends the block. A "(1) Step" line is a
         * step heading.
         *
         * @return list<array{type:string, items?:list<string>, text?:string}>
         */
        public static function blocks(string $text): array {
            $text   = str_replace(array("\r\n", "\r"), "\n", $text);
            $blocks = array();
            $para   = '';
            $list   = null; // array{type:string, items:list<string>}|null
            $flush  = static function () use (&$blocks, &$para, &$list): void {
                if ($para !== '') {
                    $blocks[] = array('type' => 'p', 'text' => trim($para));
                    $para     = '';
                }
                if ($list !== null) {
                    $blocks[] = $list;
                    $list     = null;
                }
            };
            foreach (explode("\n", $text) as $line) {
                $line = rtrim($line);
                if (trim($line) === '') {
                    $flush();
                    continue;
                }
                if (preg_match(self::BULLET, $line, $m) === 1) {
                    if ($list === null || $list['type'] !== 'ul') {
                        $flush();
                        $list = array('type' => 'ul', 'items' => array());
                    }
                    $list['items'][] = trim($m[1]);
                    continue;
                }
                if (preg_match(self::NUMBERED, $line, $m) === 1) {
                    if ($list === null || $list['type'] !== 'ol') {
                        $flush();
                        $list = array('type' => 'ol', 'items' => array());
                    }
                    $list['items'][] = trim($m[2]);
                    continue;
                }
                if (preg_match(self::STEP, $line) === 1) {
                    $flush();
                    $blocks[] = array('type' => 'step', 'text' => trim($line));
                    continue;
                }
                if ($list !== null) {
                    // Soft-wrapped continuation of the last list item.
                    $last                         = count($list['items']) - 1;
                    $list['items'][ $last ]       = trim($list['items'][ $last ] . ' ' . trim($line));
                    continue;
                }
                $para = $para === '' ? trim($line) : $para . ' ' . trim($line);
            }
            $flush();
            return $blocks;
        }

        /**
         * Blocks as HTML. Every value is escaped. Bare URLs are not linked here.
         */
        public static function html(string $text): string {
            $html = '';
            foreach (self::blocks($text) as $block) {
                if ($block['type'] === 'ul' || $block['type'] === 'ol') {
                    $html .= '<' . $block['type'] . '>';
                    foreach ($block['items'] as $item) {
                        $html .= '<li>' . esc_html($item) . '</li>';
                    }
                    $html .= '</' . $block['type'] . '>';
                } elseif ($block['type'] === 'step') {
                    $html .= '<p class="fides-uc-step"><strong>' . esc_html($block['text']) . '</strong></p>';
                } else {
                    $html .= '<p>' . esc_html($block['text']) . '</p>';
                }
            }
            return $html;
        }

        /** The text with all line breaks and list markers flattened to single spaces (for search and meta text). */
        public static function flat(string $text): string {
            $parts = array();
            foreach (self::blocks($text) as $block) {
                if (isset($block['items'])) {
                    $parts = array_merge($parts, $block['items']);
                } else {
                    $parts[] = (string) $block['text'];
                }
            }
            return trim((string) preg_replace('/\s+/u', ' ', implode(' ', $parts)));
        }

        /**
         * Literal source fragment that ends on a full sentence.
         *
         * Prose sentences are taken in order (list items and step headings are skipped, because a bullet is not a
         * summary) until the next sentence would pass $limit. The first sentence is always kept, even when it is
         * longer than $limit. Text without any sentence end gives ''. The words are never changed.
         */
        public static function excerpt(string $text, int $limit = 240): string {
            $prose = array();
            foreach (self::blocks($text) as $block) {
                if ($block['type'] === 'p') {
                    $prose[] = (string) $block['text'];
                }
            }
            $out = '';
            foreach ($prose as $paragraph) {
                // Sentences end at . ! ? (also before a closing quote or bracket) followed by a space or the end.
                preg_match_all('/.+?(?:[.!?]["\')\]]?(?=\s|$)|$)/us', $paragraph, $found);
                foreach ($found[0] as $sentence) {
                    $sentence = trim($sentence);
                    if ($sentence === '' || preg_match('/[.!?]["\')\]]?$/u', $sentence) !== 1) {
                        // An unfinished tail never counts as a sentence.
                        continue;
                    }
                    $candidate = $out === '' ? $sentence : $out . ' ' . $sentence;
                    if ($out !== '' && mb_strlen($candidate) > $limit) {
                        return $out;
                    }
                    $out = $candidate;
                    if (mb_strlen($out) >= (int) ($limit * 0.6)) {
                        return $out;
                    }
                }
            }
            return $out;
        }

        /**
         * Meta description: the excerpt when it is short enough, otherwise the same text cut at a word end with an
         * ellipsis. Falls back to the flattened text when the source has no full sentence.
         */
        public static function meta_description(string $text, int $limit = 160): string {
            $excerpt = self::excerpt($text, $limit);
            $base    = $excerpt !== '' ? $excerpt : self::flat($text);
            if (mb_strlen($base) <= $limit) {
                return $base;
            }
            $cut = mb_substr($base, 0, $limit - 1);
            $cut = (string) preg_replace('/\s+\S*$/u', '', $cut);
            return rtrim($cut, " ,;:-–") . '…';
        }
    }
}
