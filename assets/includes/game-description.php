<?php

function gm_description_url(string $url, bool $allowRelative = false): bool
{
    if ($url === '' || preg_match('~[\x00-\x20\x7f]~', $url) || strpos($url, '\\') !== false) {
        return false;
    }
    if ($allowRelative && ($url[0] === '#' || ($url[0] === '/' && substr($url, 0, 2) !== '//'))) {
        return true;
    }
    return preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function gm_description_text(DOMNode $target, string $text): void
{
    $doc = $target->ownerDocument;
    $pattern = '~\[([^\]\r\n]+)\]\((https?://[^\s<>()]+)\)|(?<![\pL\pN_])(https?://[^\s<>"\x27]+)~iu';
    if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL)) {
        $target->appendChild($doc->createTextNode($text));
        return;
    }
    $cursor = 0;
    foreach ($matches as $match) {
        [$token, $offset] = $match[0];
        $target->appendChild($doc->createTextNode(substr($text, $cursor, $offset - $cursor)));
        $markdown = $match[2][0] !== null;
        $url = $markdown ? $match[2][0] : rtrim($match[3][0], '.,;:!?]}');
        if (!$markdown) {
            while (substr($url, -1) === ')' && substr_count($url, ')') > substr_count($url, '(')) {
                $url = rtrim(substr($url, 0, -1), '.,;:!?]}');
            }
        }
        if (gm_description_url($url)) {
            $anchor = $doc->createElement('a');
            $anchor->setAttribute('href', $url);
            $anchor->setAttribute('style', 'text-decoration:underline;overflow-wrap:anywhere');
            $anchor->appendChild($doc->createTextNode($markdown ? $match[1][0] : $url));
            $target->appendChild($anchor);
            if (!$markdown) $target->appendChild($doc->createTextNode(substr($token, strlen($url))));
        } else {
            $target->appendChild($doc->createTextNode($token));
        }
        $cursor = $offset + strlen($token);
    }
    $target->appendChild($doc->createTextNode(substr($text, $cursor)));
}

function gm_description_copy(DOMNode $source, DOMNode $target, bool $linkify = true): void
{
    $doc = $target->ownerDocument;
    $allowed = ['p','div','br','b','strong','i','em','u','s','small','h2','h3','h4','ul','ol','li','blockquote','code','pre','a'];
    foreach ($source->childNodes as $child) {
        if ($child instanceof DOMText) {
            if ($linkify) gm_description_text($target, $child->data);
            else $target->appendChild($doc->createTextNode($child->data));
            continue;
        }
        if (!$child instanceof DOMElement) continue;
        $tag = $child->tagName;
        if (in_array($tag, ['script','style','iframe','object','svg','math','template'], true)) continue;
        if (!in_array($tag, $allowed, true)) {
            gm_description_copy($child, $target, $linkify);
            continue;
        }
        if ($tag === 'a' && !gm_description_url($child->getAttribute('href'), true)) {
            gm_description_copy($child, $target, false);
            continue;
        }
        $out = $doc->createElement($tag);
        if ($tag === 'a') {
            $out->setAttribute('href', $child->getAttribute('href'));
            $rel = array_intersect(preg_split('/\s+/', strtolower($child->getAttribute('rel'))), ['nofollow','ugc','sponsored','noopener','noreferrer']);
            if ($rel) $out->setAttribute('rel', implode(' ', $rel));
        }
        gm_description_copy($child, $out, $linkify && !in_array($tag, ['a','pre','code'], true));
        $target->appendChild($out);
    }
}

function gm_render_game_description(string $html): string
{
    $html = html_entity_decode(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $source = new DOMDocument('1.0', 'UTF-8');
    $source->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $body = $source->getElementsByTagName('body')->item(0);
    if (!$body) return '';
    $output = new DOMDocument('1.0', 'UTF-8');
    $wrapper = $output->appendChild($output->createElement('div'));
    gm_description_copy($body, $wrapper);
    $rendered = '';
    foreach ($wrapper->childNodes as $node) $rendered .= $output->saveHTML($node);
    return $rendered;
}

