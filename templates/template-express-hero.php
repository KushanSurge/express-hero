<?php
/**
 * Template Name: Express Hero
 *
 * Loaded via the template_include filter (see Exphero_Template) rather than
 * copied into the active theme. get_header()/get_footer() include the
 * theme's own header.php/footer.php, so standard theme hooks (wp_head,
 * wp_body_open, wp_footer, and any theme-specific hooks inside them) fire
 * exactly as they would for any other page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<?php echo Exphero_Express_Hero::render_output(); ?>

<?php
get_footer();
