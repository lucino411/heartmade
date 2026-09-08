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
	<?php
	$meta_desc = get_bloginfo('description');
	if (is_singular()) {
		$post = get_post();
		$meta_desc = has_excerpt() ? get_the_excerpt() : wp_trim_words(wp_strip_all_tags($post->post_content), 25);
	}
	$meta_desc = $meta_desc ?: get_bloginfo('name');
	?>
	<meta name="description" content="<?php echo esc_attr($meta_desc); ?>">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800;900&display=swap"
		rel="stylesheet" />
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100;300;400;500;600;700;800;900&display=swap"
		rel="stylesheet" />
	<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Montserrat:wght@500;600;700&display=swap"
		rel="stylesheet" />

	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
	<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>


	<?php /* Estilos movidos a assets/css/styles.css */ ?>
	<?php wp_head(); ?>
</head>

<body <?php body_class('bg-background dark:bg-background-dark font-display overflow-x-hidden'); ?>>

	<?php wp_body_open(); ?>

	<div id="page">
		<a href="#content" class="sr-only"><?php esc_html_e('Skip to content', '_wt'); ?></a>

		<?php get_template_part('template-parts/layout/header', 'content'); ?>

		<div id="content">