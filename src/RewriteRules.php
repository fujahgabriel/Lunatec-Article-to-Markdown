<?php

namespace Lunatec\ArticleToMarkdown;

// Deny direct access to this file.
defined( 'ABSPATH' ) || exit;

class RewriteRules
{
    const QUERY_VAR = 'lunamd';

    public function __construct()
    {
        add_action('init', [$this, 'addRewriteRules']);
        add_filter('query_vars', [$this, 'addQueryVars']);
    }

    public function addRewriteRules()
    {
        add_rewrite_rule(
            '([^/]+)\.md$',
            'index.php?name=$matches[1]&' . self::QUERY_VAR . '=1',
            'top'
        );
    }

    public function addQueryVars(array $vars): array
    {
        $vars[] = self::QUERY_VAR;
        return $vars;
    }

    /**
     * Flush rewrite rules on plugin activation.
     * This function should be called only once on activation.
     */
    public static function activate()
    {
        $rewrites = new self();
        $rewrites->addRewriteRules(); // Add the rule
        flush_rewrite_rules();
    }

    /**
     * Flush rewrite rules on plugin deactivation.
     * This function should be called only once on deactivation.
     */
    public static function deactivate()
    {
        flush_rewrite_rules();
    }
}
