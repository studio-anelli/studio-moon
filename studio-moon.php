<?php
/**
 * Plugin Name: Studio Moon
 * GitHub Plugin URI: https://github.com/studio-anelli/studio-moon
 * Primary Branch: main
 * Description: Atmospheric image loading, optional Lenis smooth scrolling and image, background or section parallax.
 * Version: 0.4.2
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Anelli Studio
 * License: GPL-2.0-or-later
 * Text Domain: studio-moon
 */
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'SM_ATMOSPHERE_VERSION', '0.4.2' );
require_once __DIR__ . '/includes/class-palette.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-frontend.php';
Palette::boot();
Settings::boot();
Frontend::boot();
