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
                'remove_nodes' => 'script style iframe object embed form input button select textarea',
            ]);

            // Process WordPress shortcodes and get clean HTML content
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
            $html_content = apply_filters('the_content', $post->post_content);
            
            // Clean the HTML before markdown conversion
            $html_content = $this->cleanHtmlForMarkdown($html_content);
            
            $markdown_content = $converter->convert($html_content);
            
            // Sanitize markdown content to prevent XSS while preserving markdown structure
            $markdown_content = $this->sanitizeMarkdownContent($markdown_content);

            header('Content-Type: text/markdown; charset=' . get_option('blog_charset'));

            // Output YAML Front Matter
            echo "---" . PHP_EOL;
            echo "title: \"" . $this->escapeForYaml(get_the_title()) . "\"" . PHP_EOL;
            echo "date: \"" . get_the_date('Y-m-d') . "\"" . PHP_EOL;
            echo "author: \"" . $this->escapeForYaml(get_the_author()) . "\"" . PHP_EOL;

            $tags = wp_get_post_tags($post->ID);
            if (!empty($tags)) {
                // Properly escaped for YAML context within array_map function.
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo "tags: [" . implode(', ', array_map(function($tag) { return '"' . $this->escapeForYaml($tag->name) . '"'; }, $tags)) . "]" . PHP_EOL;
            }

            $categories = get_the_category($post->ID);
            if (!empty($categories)) {
                // Properly escaped for YAML context within array_map function.
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo "categories: [" . implode(', ', array_map(function($category) { return '"' . $this->escapeForYaml($category->name) . '"'; }, $categories)) . "]" . PHP_EOL;
            }

            echo "url: \"" . esc_url(get_permalink($post->ID)) . "\"" . PHP_EOL;
            echo "---" . PHP_EOL . PHP_EOL;

            // Output Markdown content
            // Since this is text/markdown content type, escape as plain text to prevent XSS
            echo esc_html($markdown_content);

            exit;
        }
    }

    private function acceptsMarkdown(): bool
    {
        // Check if the Accept header contains 'text/markdown'
        $accept_header = sanitize_text_field(wp_unslash($_SERVER['HTTP_ACCEPT'] ?? ''));
        return str_contains($accept_header, 'text/markdown');
    }

    /**
     * Clean HTML content before markdown conversion.
     * Removes complex interactive elements and simplifies structures that don't translate well to markdown.
     */
    private function cleanHtmlForMarkdown(string $html): string
    {
        // Remove form elements and interactive components entirely
        $html = preg_replace('/<form[^>]*>.*?<\/form>/is', '', $html);
        $html = preg_replace('/<button[^>]*>.*?<\/button>/is', '', $html);
        $html = preg_replace('/<input[^>]*\/?>/is', '', $html);
        $html = preg_replace('/<select[^>]*>.*?<\/select>/is', '', $html);
        $html = preg_replace('/<textarea[^>]*>.*?<\/textarea>/is', '', $html);
        
        // Remove complex div structures that are likely popups, modals, or complex layouts
        $html = preg_replace('/<div[^>]*class="[^"]*popup[^"]*"[^>]*>.*?<\/div>/is', '', $html);
        $html = preg_replace('/<div[^>]*class="[^"]*modal[^"]*"[^>]*>.*?<\/div>/is', '', $html);
        $html = preg_replace('/<div[^>]*class="[^"]*mrm-[^"]*"[^>]*>.*?<\/div>/is', '', $html);
        $html = preg_replace('/<div[^>]*class="[^"]*mintmrm[^"]*"[^>]*>.*?<\/div>/is', '', $html);
        
        // Remove WordPress block wrapper divs but keep content
        $html = preg_replace('/<div class="wp-block-[^"]*"[^>]*>(.*?)<\/div>/s', '$1', $html);
        
        // Simplify complex span structures
        $html = preg_replace('/<span[^>]*aria-hidden="true"[^>]*>.*?<\/span>/is', '', $html);
        
        // Convert simple buttons to text with emphasis
        $html = preg_replace('/<button[^>]*class="[^"]*trigger[^"]*"[^>]*>(.*?)<\/button>/is', '**$1**', $html);
        
        // Remove SVG elements
        $html = preg_replace('/<svg[^>]*>.*?<\/svg>/is', '', $html);
        
        // Remove empty paragraphs and divs
        $html = preg_replace('/<p[^>]*>\s*<\/p>/is', '', $html);
        $html = preg_replace('/<div[^>]*>\s*<\/div>/is', '', $html);
        
        // Clean up multiple whitespace/newlines
        $html = preg_replace('/\s+/', ' ', $html);
        $html = trim($html);
        
        return $html;
    }

    /**
     * Sanitize markdown content to prevent XSS while preserving markdown structure.
     * This removes potentially dangerous HTML but keeps safe markdown formatting.
     */
    private function sanitizeMarkdownContent(string $markdown): string
    {
        // Remove any remaining HTML script/style/iframe tags that might have been missed
        $markdown = preg_replace('/<(script|style|iframe)[^>]*>.*?<\/\\1>/is', '', $markdown);
        
        // Remove any HTML with javascript: URLs
        $markdown = preg_replace('/\bhref\s*=\s*["\']?javascript:/i', 'href="#"', $markdown);
        $markdown = preg_replace('/\bsrc\s*=\s*["\']?javascript:/i', 'src="#"', $markdown);
        
        // Remove HTML event handlers (onclick, onload, etc.)
        $markdown = preg_replace('/\bon[a-z]+\s*=\s*["\'][^"\'>]*["\']?/i', '', $markdown);
        
        // Remove any remaining complex HTML structures that escaped the initial cleaning
        $markdown = preg_replace('/<div[^>]*class="[^"]*wrapper[^"]*"[^>]*>.*?<\/div>/is', '', $markdown);
        $markdown = preg_replace('/<input[^>]*>/is', '', $markdown);
        $markdown = preg_replace('/<label[^>]*>.*?<\/label>/is', '', $markdown);
        
        // Clean up excessive whitespace and empty lines
        $markdown = preg_replace('/\n\s*\n\s*\n+/', "\n\n", $markdown);
        $markdown = preg_replace('/[ \t]+/', ' ', $markdown);
        $markdown = trim($markdown);
        
        return $markdown;
    }

    /**
     * Safely escape a string for YAML output.
     * This handles quotes, newlines, and YAML metacharacters.
     */
    private function escapeForYaml(string $value): string
    {
        // First sanitize the input
        $value = sanitize_text_field($value);
        
        // Escape backslashes and quotes for JSON-style quoting in YAML
        $value = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
        
        // Handle newlines and other control characters
        $value = str_replace(["\n", "\r", "\t"], ['\\n', '\\r', '\\t'], $value);
        
        return $value;
    }
}
