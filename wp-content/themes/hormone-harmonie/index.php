<?php defined('ABSPATH') || exit; get_header(); ?>
<div class="hh-container hh-posts">
<?php if(!is_singular()) { ?><h1 class="hh-section-title"><?php echo is_home() ? 'Conseils et événements' : esc_html(get_the_archive_title()); ?></h1><?php }
if(have_posts()) : while(have_posts()) : the_post(); ?>
<article <?php post_class('hh-post'); ?>><?php if(is_singular()) { ?><h1><?php the_title(); ?></h1><?php } else { ?><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php } ?>
<?php the_post_thumbnail('large'); if(is_singular()) { the_content(); wp_link_pages(); } else { the_excerpt(); } ?></article>
<?php endwhile; the_posts_pagination(); else : ?><p class="hh-empty">Aucun contenu disponible pour le moment.</p><?php endif; ?></div>
<?php get_footer(); ?>
