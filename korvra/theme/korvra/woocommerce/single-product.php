<?php
/** @version 1.6.4 */
if (!defined('ABSPATH')) { exit; } get_header('shop'); while (have_posts()) { the_post(); wc_get_template_part('content', 'single-product'); } get_footer('shop');
