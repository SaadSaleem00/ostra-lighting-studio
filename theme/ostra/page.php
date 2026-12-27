<?php get_header(); the_post(); ?>
<article class="wrap page-body">
	<h1><?php the_title(); ?></h1>
	<div class="prose"><?php the_content(); ?></div>
</article>
<?php get_footer(); ?>