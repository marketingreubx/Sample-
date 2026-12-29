<?php if (!defined('ABSPATH')) { exit; } get_header(); the_post();
if (is_page('staff')) { echo '<main id="main">'; the_content(); echo '</main>'; get_footer(); return; }
$wide = is_cart() || is_checkout() || is_account_page() || is_page('build-a-set'); ?>
<main id="main" class="<?php echo $wide ? 'wrap pg pg--wide' : 'wrap pg'; ?>"><h1 class="page__t"><?php the_title(); ?></h1><div class="prose"><?php the_content(); ?></div></main><?php get_footer();
