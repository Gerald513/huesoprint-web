<?php
/**
 * Plantilla de Entrada Individual
 *
 * @package Hueso_Print
 */

get_header();
?>

<main class="hp-main-content">
    <div class="hp-container">
        <?php while ( have_posts() ) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <header style="margin-bottom: 24px;">
                    <h1 style="font-size: clamp(24px, 3vw, 36px); font-weight: 900; margin: 0 0 8px;">
                        <?php the_title(); ?>
                    </h1>
                </header>
                <div class="entry-content">
                    <?php the_content(); ?>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
</main>

<?php
get_footer();
