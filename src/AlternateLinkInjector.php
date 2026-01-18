<?php

namespace Lunatec\ArticleToMarkdown;

// Deny direct access to this file.
defined( 'ABSPATH' ) || exit;

class AlternateLinkInjector
{
    public function __construct()
    {
        add_action('wp_head', [$this, 'addAlternateLink']);
    }

    public function addAlternateLink()
    {
        if (is_singular()) {
            global $post;
            $markdown_url = get_permalink($post->ID);
            // Replace trailing slash with .md if permalink ends with a slash, otherwise append .md
            if (substr($markdown_url, -1) === '/') {
                $markdown_url = rtrim($markdown_url, '/') . '.md';
            } else {
                $markdown_url .= '.md';
            }

            echo '<link rel="alternate" type="text/markdown" title="Markdown Version" href="' . esc_url($markdown_url) . '">' . PHP_EOL;
        }
    }
}
