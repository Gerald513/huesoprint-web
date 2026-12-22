<?php
/**
 * Plantilla de Páginas (Carrito, Checkout, Mi Cuenta, Páginas generales)
 *
 * @package Hueso_Print
 */

get_header();
?>

<main class="hp-main-content">
    <div class="hp-container">
        <?php while ( have_posts() ) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <header style="margin-bottom: 24px; border-bottom: 2px solid var(--hp-border); padding-bottom: 12px;">
                    <h1 style="font-size: clamp(24px, 3vw, 34px); font-weight: 900; text-transform: uppercase; margin: 0;">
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
