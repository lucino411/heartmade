/* Sobre Nosotros */
document.addEventListener('DOMContentLoaded', function() {
  const marquee = document.querySelector('.animate-marquee');
  if (!marquee) return;

  let isPaused = false;
  marquee.parentElement.addEventListener('mouseenter', () => isPaused = true);
  marquee.parentElement.addEventListener('mouseleave', () => isPaused = false);

  const images = marquee.querySelectorAll('img');
  let loaded = 0;
  const total = images.length;

  function startScroll() {
    let translateX = 0;
    const speed = 0.4;

    function animate() {
      if (!isPaused) {
        translateX -= speed;
        marquee.style.transform = `translateX(${translateX}px)`;

        const firstItem = marquee.children[0];
        if (!firstItem) return;

        const computedStyle = window.getComputedStyle(marquee);
        const gap = parseFloat(computedStyle.gap) || 0;

        const itemRight = firstItem.offsetLeft + translateX + firstItem.offsetWidth;
        if (itemRight < 0) {
          marquee.appendChild(firstItem);
          translateX += firstItem.offsetWidth + gap;
          marquee.style.transform = `translateX(${translateX}px)`;
        }
      }
      requestAnimationFrame(animate);
    }
    requestAnimationFrame(animate);
  }

  if (total === 0) {
    startScroll();
  } else {
    images.forEach(img => {
      const checkLoaded = () => {
        loaded++;
        if (loaded === total) startScroll();
      };
      if (img.complete) checkLoaded();
      else {
        img.addEventListener('load', checkLoaded);
        img.addEventListener('error', checkLoaded);
      }
    });
  }
});
