<?php get_header(); ?>
<main class="wrap page"><?php if (have_posts()) : while (have_posts()) : the_post(); ?>
<h1 class="page-h"><?php the_title(); ?></h1><div class="entry"><?php the_content(); ?></div>
<?php endwhile; else : ?><h1 class="page-h">Nothing here</h1><p>We couldn’t find that. <a class="ul" href="<?php echo esc_url(home_url('/')); ?>">Back home</a></p><?php endif; ?></main>
<?php get_footer(); ?>
