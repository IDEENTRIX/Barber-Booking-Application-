<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Shared Filament styles powered by "The Fade" tokens (/css/fade-tokens.css).
 * Keeps zero hardcoded palette hex values in Filament panel definitions.
 */
class FadeFilamentTheme
{
    public static function styles(): HtmlString
    {
        return new HtmlString(<<<'HTML'
<link rel="stylesheet" href="/css/fade-tokens.css">
<style>
    body.fi-body {
        background-color: var(--fade-bg) !important;
        color: var(--fade-ink);
        font-family: var(--fade-font-body);
    }

    .fi-topbar nav,
    .fi-topbar > nav,
    .fi-topbar {
        background-color: var(--fade-surface) !important;
        border-bottom: var(--fade-stroke) solid var(--fade-border) !important;
        box-shadow: none !important;
    }

    .fi-sidebar {
        background-color: var(--fade-surface-subtle) !important;
        border-right: var(--fade-stroke) solid var(--fade-border) !important;
    }

    .fi-header-heading,
    .fi-wi-stats-overview-stat-value {
        font-family: var(--fade-font-display) !important;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.015em;
    }

    .fi-section,
    .fi-wi-stats-overview-stat,
    .fi-ta-ctn,
    .fi-simple-main {
        background-color: var(--fade-surface) !important;
        border: var(--fade-stroke) solid var(--fade-border) !important;
        border-radius: var(--fade-radius-sm) !important;
        box-shadow: none !important;
    }

    .fi-btn {
        min-height: var(--fade-touch-min);
        border-radius: var(--fade-radius-sm) !important;
    }

    .fi-sidebar-item-active > a,
    .fi-sidebar-item-active > button {
        background-color: var(--fade-open-slot) !important;
        color: var(--fade-on-open-slot) !important;
        border-left: 3px solid var(--fade-primary) !important;
        border-radius: var(--fade-radius-xs) !important;
    }
</style>
HTML);
    }
}
