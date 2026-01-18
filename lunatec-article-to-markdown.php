<?php
/**
 * Plugin Name: Lunatec Article to Markdown
 * Plugin URI:  https://github.com/fujahgabriel/Lunatec-Article-to-Markdown
 * Description: Exposes a clean Markdown version of WordPress posts for AI agents and LLMs.
 * Version:     1.0.0
 * Author:      Fujah Gabriel
 * Author URI:  https://github.com/fujahgabriel
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lunatec-article-to-markdown
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 8.1
 */

// Deny direct access to this file.
defined( 'ABSPATH' ) || die( 'No direct script access allowed.' );

// Bootstrap the plugin.
require_once __DIR__ . '/vendor/autoload.php';

use Lunatec\ArticleToMarkdown\RewriteRules;
use Lunatec\ArticleToMarkdown\MarkdownRenderer;
use Lunatec\ArticleToMarkdown\AlternateLinkInjector;

// Register activation and deactivation hooks.
register_activation_hook( __FILE__, [RewriteRules::class, 'activate'] );
register_deactivation_hook( __FILE__, [RewriteRules::class, 'deactivate'] );

// Initialize the plugin components.
$lunatec_amd_rewrite_rules = new RewriteRules();
$lunatec_amd_markdown_renderer = new MarkdownRenderer();
$lunatec_amd_alternate_link_injector = new AlternateLinkInjector();


