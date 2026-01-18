<?php

namespace Lunatec\ArticleToMarkdown;

// Deny direct access to this file.
defined( 'ABSPATH' ) || exit;

class MarkdownRenderer
{
    public function __construct()
    {
        add_action('template_redirect', [$this, 'serveMarkdown']);
    }

    public function serveMarkdown()
    {
        // Check if it's a singular post and the .md query var is set or Accept header is text/markdown
        if (is_singular() && (get_query_var(RewriteRules::QUERY_VAR) || $this->acceptsMarkdown())) {
            // Prevent WordPress from rendering the usual HTML template
            remove_action('template_redirect', 'redirect_canonical');

            // Get the current post
            global $post;
            setup_postdata($post);

            $converter = new \League\HTMLToMarkdown\HtmlConverter([
                'strip_tags' => false,
                'hard_break' => true,
            ]);

            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            $html_content = apply_filters('the_content', $post->post_content);
            $markdown_content = $converter->convert($html_content);

            header('Content-Type: text/markdown; charset=' . get_option('blog_charset'));

            // Output YAML Front Matter
            echo "---" . PHP_EOL;
            echo "title: \"" . esc_attr(get_the_title()) . "\"" . PHP_EOL;
            echo "date: \"" . get_the_date('Y-m-d') . "\"" . PHP_EOL;
            echo "author: \"" . esc_attr(get_the_author()) . "\"" . PHP_EOL;

            $tags = wp_get_post_tags($post->ID);
            if (!empty($tags)) {
                // False positive: escaping is handled within the array_map function.
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo "tags: [" . implode(', ', array_map(function($tag) { return '"' . esc_attr($tag->name) . '"'; }, $tags)) . "]" . PHP_EOL;
            }

            $categories = get_the_category($post->ID);
            if (!empty($categories)) {
                // False positive: escaping is handled within the array_map function.
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo "categories: [" . implode(', ', array_map(function($category) { return '"' . esc_attr($category->name) . '"'; }, $categories)) . "]" . PHP_EOL;
            }

            echo "url: \"" . esc_url(get_permalink($post->ID)) . "\"" . PHP_EOL;
            echo "---" . PHP_EOL . PHP_EOL;

            // Output Markdown content
            // The league/html-to-markdown library is trusted to produce safe Markdown.
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $markdown_content;

            exit;
        }
    }

    private function acceptsMarkdown(): bool
    {
        // Check if the Accept header contains 'text/markdown'
        $accept_header = sanitize_text_field(wp_unslash($_SERVER['HTTP_ACCEPT'] ?? ''));
        return str_contains($accept_header, 'text/markdown');
    }
}
