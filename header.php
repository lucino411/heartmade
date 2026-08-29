<?php
/**
 * The header for our theme
 *
 * This is the template that displays the `head` element and everything up
 * until the `#content` element.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package _wt
 */

?><!doctype html>
<html <?php language_attributes(); ?>>

<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800;900&display=swap"
		rel="stylesheet" />
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100;300;400;500;600;700;800;900&display=swap"
		rel="stylesheet" />
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Montserrat:wght@500;600;700&display=swap"
		rel="stylesheet" />
	<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block"
		rel="stylesheet" />
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
	<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
	<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
	<script id="tailwind-config">
		tailwind.config = {
			darkMode: "class",
			theme: {
				extend: {
					colors: {
						"on-primary-fixed-variant": "#8a1921",
						"surface-bright": "#fcf9f8",
						"on-surface-variant": "#584140",
						"primary-fixed-dim": "#ffb3b0",
						"on-secondary-container": "#646464",
						"on-error": "#ffffff",
						"inverse-surface": "#303030",
						"on-background": "#1b1c1c",
						"inverse-primary": "#ffb3b0",
						"tertiary-container": "#6a6860",
						"inverse-on-surface": "#f3f0f0",
						"surface-tint": "#ac3236",
						"primary-fixed": "#ffdad8",
						"primary-container": "#b83b3e",
						"on-tertiary": "#ffffff",
						"surface-dim": "#dcd9d9",
						"outline-variant": "#dfbfbd",
						"surface": "#fcf9f8",
						"on-secondary-fixed-variant": "#474747",
						"on-secondary-fixed": "#1b1c1c",
						"tertiary-fixed": "#e6e2d8",
						"primary": "#972229",
						"on-primary": "#ffffff",
						"surface-container-highest": "#e4e2e1",
						"on-tertiary-fixed": "#1c1c16",
						"on-primary-fixed": "#410006",
						"surface-container-high": "#eae7e7",
						"outline": "#8c716f",
						"on-tertiary-container": "#ebe7de",
						"secondary-fixed": "#e4e2e2",
						"secondary": "#5e5e5e",
						"surface-variant": "#e4e2e1",
						"on-error-container": "#93000a",
						"secondary-fixed-dim": "#c8c6c6",
						"error": "#ba1a1a",
						"on-primary-container": "#ffe0de",
						"tertiary": "#515049",
						"surface-container-lowest": "#ffffff",
						"surface-container": "#f0eded",
						"error-container": "#ffdad6",
						"background": "#fcf9f8",
						"background-light": "#fffefd",
						"on-secondary": "#ffffff",
						"on-surface": "#1b1c1c",
						"tertiary-fixed-dim": "#cac6bd",
						"surface-container-low": "#f6f3f2",
						"secondary-container": "#e4e2e2",
						"on-tertiary-fixed-variant": "#484740"
					},
					fontFamily: {
						"display": ["Public Sans", "sans-serif"],
						"inter": ["Inter", "sans-serif"],
						"headline": ["Inter"],
						"body": ["Inter"],
						"label": ["Inter"],
						"headline-xl": ["Montserrat"],
						"headline-md": ["Montserrat"],
						"nav-link": ["Be Vietnam Pro"],
						"body-lg": ["Be Vietnam Pro"],
						"label-md": ["Be Vietnam Pro"],
						"body-md": ["Be Vietnam Pro"],
						"headline-lg": ["Montserrat"],
						"headline-lg-mobile": ["Montserrat"]
					},
					borderRadius: {
						"DEFAULT": "0.25rem",
						"lg": "0.5rem",
						"xl": "0.75rem",
						"full": "9999px"
					},
					spacing: {
						"header-height": "120px",
						"section-gap": "80px",
						"gutter": "24px",
						"margin-mobile": "20px",
						"margin-desktop": "64px",
						"container-max": "1280px"
					},
					fontSize: {
						"headline-xl": ["48px", { "lineHeight": "1.2", "letterSpacing": "-0.02em", "fontWeight": "700" }],
						"headline-md": ["24px", { "lineHeight": "1.4", "fontWeight": "500" }],
						"nav-link": ["15px", { "lineHeight": "1.2", "fontWeight": "500" }],
						"body-lg": ["18px", { "lineHeight": "1.6", "fontWeight": "400" }],
						"label-md": ["14px", { "lineHeight": "1.2", "letterSpacing": "0.05em", "fontWeight": "600" }],
						"body-md": ["16px", { "lineHeight": "1.6", "fontWeight": "400" }],
						"headline-lg": ["32px", { "lineHeight": "1.3", "fontWeight": "600" }],
						"headline-lg-mobile": ["28px", { "lineHeight": "1.3", "fontWeight": "600" }]
					}
				},
			},
		}
	</script>
	<?php /* Estilos movidos a assets/css/styles.css */ ?>
	<?php wp_head(); ?>
</head>

<body <?php body_class('bg-background dark:bg-background-dark font-display overflow-x-hidden'); ?>>

	<?php wp_body_open(); ?>

	<div id="page">
		<a href="#content" class="sr-only"><?php esc_html_e('Skip to content', '_wt'); ?></a>

		<?php get_template_part('template-parts/layout/header', 'content'); ?>

		<div id="content">