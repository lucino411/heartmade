<?php
/**
 * Template Name: Documentos Footer
 *
 * @package _wt
 */

get_header();
?>

<?php
// Extraer headings H2 del contenido para generar el Índice
$content = get_the_content();
$headings = array();

if ($content) {
    preg_match_all('/<h2[^>]*>(.*?)<\/h2>/i', $content, $matches);
    if (!empty($matches[0])) {
        foreach ($matches[0] as $heading) {
            // Extraer texto del heading
            preg_match('/<h2[^>]*>(.*?)<\/h2>/i', $heading, $text_match);
            $text = strip_tags($text_match[1]);
            
            // Generar slug para el anchor
            $slug = sanitize_title($text);
            
            $headings[] = array(
                'text' => $text,
                'slug' => $slug
            );
        }
    }
}

$show_sidebar = !empty($headings);
?>

<?php /* Estilos movidos a assets/css/styles.css */ ?>

<section id="primary" class="px-12 py-20 max-w-7xl mx-auto">
    
    <?php if ($show_sidebar): ?>
    <div class="flex flex-col lg:flex-row gap-16 mb-20">
        <!-- Sidebar Índice -->
        <aside class="lg:w-64 flex-shrink-0">
            <div class="sticky top-32 space-y-6">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-widest border-l-4 border-primary pl-4">Índice</h3>
                <nav class="flex flex-col gap-4 text-sm font-medium text-slate-500">
                    <?php foreach ($headings as $heading): ?>
                    <a class="hover:text-primary transition-colors" href="#<?php echo esc_attr($heading['slug']); ?>">
                        <?php echo esc_html($heading['text']); ?>
                    </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </aside>
        <!-- Contenido Principal -->
        <main id="main" class="flex-1">
    <?php else: ?>
    <main id="main" class="max-w-4xl mx-auto">
    <?php endif; ?>

        <?php
        while (have_posts()):
            the_post();
            ?>

            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

                <header class="mb-12 bg-transparent">
                    <?php
                    the_title('<h1 class="text-4xl md:text-5xl font-extrabold tracking-tight text-on-surface mb-6">', '</h1>');
                    ?>
                </header>

                <?php _wt_post_thumbnail(); ?>

                <div class="entry-content legal-content">
                <?php
                    // Agregar IDs, clases a headings y leading-relaxed a párrafos
                    add_filter('the_content', function($content) use ($headings) {
                        // Procesar H2s
                        foreach ($headings as $heading) {
                            $pattern = '/<h2([^>]*)>(.*?' . preg_quote($heading['text'], '/') . '.*?)<\/h2>/i';
                            $content = preg_replace_callback($pattern, function($matches) use ($heading) {
                                $attrs = $matches[1];
                                $inner = $matches[2];
                                if (preg_match('/class\s*=\s*["\']([^"\']*)["\']/i', $attrs, $class_match)) {
                                    $new_class = $class_match[1] . ' text-on-surface';
                                    $attrs = str_replace($class_match[0], 'class="' . $new_class . '"', $attrs);
                                } else {
                                    $attrs .= ' class="text-on-surface"';
                                }
                                return '<h2' . $attrs . ' id="' . $heading['slug'] . '">' . $inner . '</h2>';
                            }, $content);
                        }

                        // Agregar leading-relaxed a todos los <p>
                        $content = preg_replace_callback('/<p([^>]*)>/i', function($matches) {
                            $attrs = $matches[1];
                            if (preg_match('/class\s*=\s*["\']([^"\']*)["\']/i', $attrs, $class_match)) {
                                $new_class = $class_match[1] . ' leading-relaxed';
                                $attrs = str_replace($class_match[0], 'class="' . $new_class . '"', $attrs);
                            } else {
                                $attrs .= ' class="leading-relaxed"';
                            }
                            return '<p' . $attrs . '>';
                        }, $content);

                        return $content;
                    });

                    the_content();
                    ?>

                </div>

            </article>

            <?php
        endwhile;
        ?>

    <?php if ($show_sidebar): ?>
        </main>
    </div>
    <?php else: ?>
    </main>
    <?php endif; ?>

</section>

<?php
get_footer();
