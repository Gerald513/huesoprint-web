<?php
/**
 * Plantilla principal de respaldo (Index)
 *
 * @package Hueso_Print
 */

get_header();
?>

<main class="hp-main-content">
    <div class="hp-container">
        <?php if ( have_posts() ) : ?>
            <?php while ( have_posts() ) : the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?> style="margin-bottom: 36px;">
                    <h1 style="font-size: 28px; font-weight: 900; margin-bottom: 14px;">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </h1>
                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>
                </article>
            <?php endwhile; ?>
            <?php the_posts_navigation(); ?>
        <?php else : ?>
            <p><?php esc_html_e( 'No se encontraron contenidos.', 'huesoprint' ); ?></p>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();
