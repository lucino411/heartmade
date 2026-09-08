<?php
/*
Template Name: Sobre Nosotros
*/
get_header();
?>

<main>
  <!-- Hero Section -->
  <section class="relative h-[600px] flex items-center justify-center overflow-hidden">
    <?php 
    $hero_image = get_field('hero_image'); 
    $hero_title = get_field('hero_title');
    $filter_classes = $hero_title ? 'grayscale brightness-50' : '';
    ?>
    <?php if ($hero_image): ?>
      <div class="absolute inset-0 z-0">
        <img alt="<?php echo esc_attr($hero_title ?: 'Hero Image'); ?>" class="w-full h-full object-cover <?php echo esc_attr($filter_classes); ?>" src="<?php echo esc_url($hero_image); ?>" />
      </div>
    <?php endif; ?>
    <?php if ($hero_title): ?>
    <div class="relative z-10 text-center px-4">
      <h1 class="text-white text-6xl md:text-8xl font-black tracking-tighter uppercase"><?php echo esc_html($hero_title); ?></h1>
      <div class="mt-4 h-1 w-24 bg-primary mx-auto"></div>
    </div>
    <?php endif; ?>
  </section>

  <!-- Nuestra Historia -->
  <section class="py-20 bg-surface-container-lowest">
    <div class="max-w-4xl mx-auto px-8">
      <div class="flex flex-col space-y-8">
        <span class="text-primary font-bold tracking-widest uppercase text-xs"><?php echo esc_html(get_field('history_eyebrow') ?: 'Origin Story'); ?></span>
        <h2 class="text-4xl md:text-5xl font-black tracking-tighter text-on-surface leading-none"><?php echo nl2br(esc_html(get_field('history_title') ?: 'Redefiniendo el espacio a través del silencio.')); ?></h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-12 text-on-surface-variant leading-relaxed text-lg">
          <p><?php echo esc_html(get_field('history_paragraph_1') ?: 'Heartmade nació de la convicción de que el diseño excepcional no grita; respira. Fundada en 2018, nuestra firma comenzó como un pequeño taller dedicado a curar elementos arquitectónicos que priorizan la función y la pureza estética por encima de la decoración superflua.'); ?></p>
          <p><?php echo esc_html(get_field('history_paragraph_2') ?: 'Hoy, nos posicionamos como el puente entre la visión arquitectónica y la realidad tangible. Cada pieza que seleccionamos para nuestro catálogo es una oda al minimalismo estructural y a la calidad inalterable de los materiales nobles.'); ?></p>
        </div>
      </div>
    </div>
  </section>

  <!-- Misión y Visión -->
  <section class="py-16 bg-surface-container-low">
    <div class="max-w-6xl mx-auto px-8 grid grid-cols-1 md:grid-cols-2 gap-16 md:gap-24">
      <div class="flex gap-6">
        <div class="flex-shrink-0">
          <?php echo wt_get_icon(get_field('mission_icon') ?: 'architecture', 'text-4xl text-primary'); ?>
        </div>
        <div>
          <h3 class="text-2xl font-black tracking-tighter mb-4 uppercase"><?php echo esc_html(get_field('mission_title') ?: 'Misión'); ?></h3>
          <p class="text-on-surface-variant leading-relaxed"><?php echo esc_html(get_field('mission_text') ?: 'Proveer soluciones espaciales que eleven la calidad de vida mediante la simplicidad sofisticada y la precisión técnica en cada detalle.'); ?></p>
        </div>
      </div>
      <div class="flex gap-6">
        <div class="flex-shrink-0">
          <?php echo wt_get_icon(get_field('vision_icon') ?: 'visibility', 'text-4xl text-primary'); ?>
        </div>
        <div>
          <h3 class="text-2xl font-black tracking-tighter mb-4 uppercase"><?php echo esc_html(get_field('vision_title') ?: 'Visión'); ?></h3>
          <p class="text-on-surface-variant leading-relaxed"><?php echo esc_html(get_field('vision_text') ?: 'Convertirnos en el referente global del lujo silencioso, donde la arquitectura y el diseño de interiores convergen en una armonía perfecta.'); ?></p>
        </div>
      </div>
    </div>
  </section>

  <!-- Valores -->
  <section class="py-20 bg-surface-container-lowest">
    <div class="max-w-[1440px] mx-auto px-8">
      <h2 class="text-center text-4xl font-black tracking-tighter mb-12 uppercase">Nuestros Valores</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 justify-center">
        <?php for ($i = 1; $i <= 6; $i++): ?>
          <?php 
          $title = get_field("valor_{$i}_title");
          $text = get_field("valor_{$i}_text");
          
          // Fallbacks for frontend if not yet saved in backend
          $defaults = [
              1 => ['title' => 'Integridad', 'text' => 'Actuamos con honestidad y transparencia en cada paso de nuestro proceso, desde la selección de ingredientes hasta la entrega final.'],
              2 => ['title' => 'Autenticidad', 'text' => 'Celebramos los sabores reales y las recetas genuinas que transmiten nuestra verdadera esencia en cada bocado.'],
              3 => ['title' => 'Amor por el Detalle', 'text' => 'Creemos que la magia está en las pequeñas cosas; por eso, cuidamos meticulosamente la presentación y el acabado de cada creación.'],
              4 => ['title' => 'Cercanía', 'text' => 'Construimos relaciones cálidas y de confianza con nuestros clientes, acompañándolos en sus momentos más especiales.'],
              5 => ['title' => 'Excelencia', 'text' => 'Buscamos la perfección en cada receta, utilizando siempre los mejores ingredientes disponibles.'],
              6 => ['title' => 'Constancia', 'text' => 'Nos esforzamos por mantener la más alta calidad día tras día, en cada creación que sale de nuestra cocina.']
          ];
          
          if (!$title) $title = $defaults[$i]['title'];
          if (!$text) $text = $defaults[$i]['text'];

          $title_icons = [
              'Autenticidad' => 'verified',
              'Cercanía' => 'favorite',
              'Cercania' => 'favorite',
              'Excelencia' => 'star',
              'Constancia' => 'sync',
              'Integridad' => 'verified_user',
              'Amor por el Detalle' => 'diamond'
          ];
          $default_icons = [
            1 => 'verified_user', 
            2 => 'verified', 
            3 => 'diamond', 
            4 => 'favorite', 
            5 => 'star',
            6 => 'sync'
          ];
          
          $icon_name = isset($title_icons[$title]) ? $title_icons[$title] : $default_icons[$i];

          if ($title && $text):
          ?>
          <div class="p-8 bg-surface-container-low shadow-sm rounded-xl border border-outline-variant/30 flex flex-col items-center text-center">
            <?php echo wt_get_icon($icon_name, 'text-4xl text-primary mb-4'); ?>
            <h3 class="text-xl font-black tracking-tighter mb-4 uppercase"><?php echo esc_html($title); ?></h3>
            <p class="text-on-surface-variant leading-relaxed"><?php echo esc_html($text); ?></p>
          </div>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
    </div>
  </section>

  <!-- Opiniones de Clientes -->
  <section class="py-20 bg-surface-bright">
    <div class="max-w-[1440px] mx-auto px-8">
      <h2 class="text-center text-4xl font-black tracking-tighter mb-12 uppercase">Voces del Espacio</h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <?php for ($i = 1; $i <= 3; $i++): ?>
          <?php 
          $name = get_field("testimonial_{$i}_name");
          $text = get_field("testimonial_{$i}_text");
          $rating = get_field("testimonial_{$i}_rating");
          if ($name && $text):
          ?>
          <div class="p-10 bg-surface-container-lowest shadow-lg shadow-slate-200/50 rounded-xl border border-outline-variant/30 flex flex-col h-full">
            <div class="flex gap-1 mb-6">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <?php echo wt_get_icon('star', 'text-primary' . ($s <= $rating ? ' font-fill' : '')); ?>
              <?php endfor; ?>
            </div>
            <p class="text-on-surface italic mb-8 leading-relaxed flex-grow"><?php echo esc_html($text); ?></p>
            <p class="font-black text-sm tracking-widest uppercase mt-auto"><?php echo esc_html($name); ?></p>
          </div>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
    </div>
  </section>

  <!-- Alianzas Estratégicas -->
  <?php
  $has_alliances = false;
  for ($i = 1; $i <= 4; $i++) {
      if (get_field("alliance_{$i}_image")) {
          $has_alliances = true;
          break;
      }
  }
  if ($has_alliances):
  ?>
  <section class="py-24 mb-12 bg-surface-container-highest/10 border-outline-variant/20 overflow-hidden">
    <div class="max-w-[1440px] mx-auto px-8">
      <h2 class="text-center text-4xl font-black tracking-tighter mb-16 uppercase"><?php echo esc_html(get_field('alliances_title') ?: 'Marcas Selectas'); ?></h2>
      <div class="relative w-full flex overflow-hidden">
        <div class="flex gap-24 items-center marquee-container w-max">
          <?php for ($t = 1; $t <= 6; $t++): ?>
          <div class="flex gap-24 items-center shrink-0 animate-marquee-track" <?php echo $t > 1 ? 'aria-hidden="true"' : ''; ?>>
            <?php for ($i = 1; $i <= 4; $i++): ?>
              <?php $alliance_image = get_field("alliance_{$i}_image"); ?>
              <?php if ($alliance_image): ?>
                <img alt="Alianza <?php echo $i; ?><?php echo $t > 1 ? ' Clone' : ''; ?>" loading="eager" decoding="sync" data-no-lazy="1" data-skip-lazy="1" class="h-40 rounded-2xl w-auto shrink-0 transition-all duration-300 cursor-pointer object-contain skip-lazy" src="<?php echo esc_url($alliance_image); ?>" />
              <?php endif; ?>
            <?php endfor; ?>
          </div>
          <?php endfor; ?>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>
</main>

<?php
get_footer();
?>