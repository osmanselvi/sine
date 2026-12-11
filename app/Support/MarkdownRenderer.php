<?php

namespace App\Support;

use App\Models\Film;
use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;

final class MarkdownRenderer
{
    /**
     * Render trusted editorial Markdown to HTML, replacing film placeholders
     * with safe server-rendered film cards.
     */
    public function render(?string $markdown): string
    {
        $markdown = (string) $markdown;

        if (trim($markdown) === '') {
            return '';
        }

        $cards = [];

        $markdown = preg_replace_callback('/\[\[film:([a-z0-9-]+)\]\]/i', function (array $matches) use (&$cards): string {
            $film = Film::query()
                ->where('slug', $matches[1])
                ->where(function ($query) {
                    $query->where('status', 'approved')->orWhereNull('status');
                })
                ->first();

            if (! $film) {
                return $matches[0];
            }

            $token = '%%FILM_CARD_'.count($cards).'%%';
            $cards[$token] = view('partials.film-card', ['film' => $film])->render();

            return $token;
        }, $markdown) ?? $markdown;

        $converter = new CommonMarkConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        $converter->getEnvironment()->addExtension(new GithubFlavoredMarkdownExtension());

        $html = (string) $converter->convert($markdown);

        foreach ($cards as $token => $card) {
            $html = str_replace('<p>'.$token.'</p>', $card, $html);
            $html = str_replace($token, $card, $html);
        }

        return $html;
    }
}
