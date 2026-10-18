<?php

function home_announcement_content(string $html): string
{
    if ($html === '' || !class_exists('DOMDocument')) {
        return $html;
    }
    $document = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    try {
        $loaded = $document->loadHTML('<?xml encoding="UTF-8"><div id="vynx-announcement-content">' . $html . '</div>', LIBXML_NONET);
        if (!$loaded) {
            return $html;
        }
        $wrapper = $document->getElementById('vynx-announcement-content');
        if (!$wrapper) {
            return $html;
        }
        $xpath = new DOMXPath($document);
        foreach ($xpath->query('.//ul/br | .//ol/br', $wrapper) as $spacer) {
            $spacer->parentNode->removeChild($spacer);
        }
        $blocks = $xpath->query('.//p | .//li | .//ul | .//ol | .//h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//h6', $wrapper);
        // Remove editor spacer blocks, not stored content or meaningful media.
        for ($index = $blocks->length - 1; $index >= 0; $index--) {
            $block = $blocks->item($index);
            $text = preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', $block->textContent);
            $media = $xpath->query('.//img | .//svg | .//video | .//audio | .//iframe | .//object | .//canvas | .//input | .//button | .//a[@id or @name]', $block);
            if ($text === '' && $media->length === 0 && !$block->hasAttribute('id')) {
                $block->parentNode->removeChild($block);
            }
        }
        $output = '';
        foreach ($wrapper->childNodes as $node) {
            $output .= $document->saveHTML($node);
        }
        return $output;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}
