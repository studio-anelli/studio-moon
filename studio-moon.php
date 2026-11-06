<?php
/**
 * Plugin Name: Studio Moon
 * GitHub Plugin URI: https://github.com/studio-anelli/studio-moon
 * Primary Branch: main
 * Description: Atmospheric image loading and permanent backgrounds, Lenis scrolling, parallax and portfolio galleries.
 * Version: 0.10.2
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Anelli Studio
 * License: GPL-2.0-or-later
 * Text Domain: studio-moon
 */
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'SM_ATMOSPHERE_VERSION', '0.10.2' );
require_once __DIR__ . '/includes/class-palette.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-frontend.php';
require_once __DIR__ . '/includes/class-sliders.php';
require_once __DIR__ . '/includes/class-hero.php';
Palette::boot();
Settings::boot();
Frontend::boot();
Sliders::boot();
Hero::boot();
