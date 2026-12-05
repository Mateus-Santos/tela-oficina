// S04A: barra contextual puramente visual, ancorada na navbar oficial.
// Usa os botoes/links Vue que ja delegam aos controles autorizados pelo Blade.
import { ref, onMounted, onUnmounted } from 'vue';

export function useBarraContextual(seletorHero) {
  const visivel = ref(false);
  const topo = ref(0);
  let frame = 0;
  let observer;
  function atualizar() {
    frame = 0;
    const nav = document.getElementById('header');
    const hero = document.querySelector(seletorHero);
    if (!nav || !hero) { visivel.value = false; return; }
    const bottom = Math.max(0, Math.ceil(nav.getBoundingClientRect().bottom));
    topo.value = bottom;
    const menuAberto = !!nav.querySelector('.navbar-collapse.show');
    visivel.value = !menuAberto && window.scrollY > 0 &&
      hero.getBoundingClientRect().bottom < bottom + 8;
  }
  function agendar() {
    if (!frame) frame = window.requestAnimationFrame(atualizar);
  }
  onMounted(() => {
    window.addEventListener('scroll', agendar, {passive:true});
    window.addEventListener('resize', agendar, {passive:true});
    const nav = document.getElementById('header');
    if (nav && 'ResizeObserver' in window) {
      observer = new ResizeObserver(agendar);
      observer.observe(nav);
    }
    atualizar();
  });
  onUnmounted(() => {
    window.removeEventListener('scroll', agendar);
    window.removeEventListener('resize', agendar);
    if (frame) window.cancelAnimationFrame(frame);
    observer?.disconnect();
  });
  return { barraVisivel: visivel, barraTopo: topo };
}
