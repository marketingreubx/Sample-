<?php get_header(); ?>
<div class="awn-wrap awn-page">
	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
		<article <?php post_class(); ?>>
			<h1 class="awn-page__title"><?php the_title(); ?></h1>
			<div class="awn-content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; else : ?>
		<h1 class="awn-page__title">Nothing found</h1>
	<?php endif; ?>
</div>
<?php get_footer();
