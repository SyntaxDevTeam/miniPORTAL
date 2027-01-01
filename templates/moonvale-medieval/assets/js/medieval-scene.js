(() => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const motionHandlers = new WeakMap();
  const visibility = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    entries.forEach(entry => entry.target.toggleAttribute('data-medieval-offscreen', !entry.isIntersecting));
  }) : null;

  const sectionEntrance = 'IntersectionObserver' in window ? new IntersectionObserver((entries, observer) => {
    entries.forEach(({target, isIntersecting}) => {
      if (!isIntersecting) return;
      target.setAttribute('data-medieval-entered', '');
      observer.unobserve(target);
    });
  }, {threshold: .13}) : null;

  function init() {
    document.querySelectorAll('[data-medieval-stage]').forEach(stage => {
      if (motionHandlers.has(stage)) return;

      const hero = stage.closest('.home-hero');
      const controls = hero.querySelector('[data-medieval-controls]');
      const motionButton = hero.querySelector('[data-medieval-motion]');
      const motionLabel = motionButton.querySelector('[data-medieval-motion-label]');
      const chapters = [...controls.querySelectorAll('[data-medieval-chapter]')];
      const descriptions = [...hero.querySelectorAll('[data-medieval-description]')];
      const depth = stage.querySelector('.medieval-depth');
      const light = stage.querySelector('.medieval-scene-light');
      const crests = stage.querySelectorAll('[data-medieval-crest]');
      const layers = new Map();
      const initial = depth.querySelector('picture');
      layers.set(initial.dataset.medievalLayer, Promise.resolve(initial));

      let selected = initial.dataset.medievalLayer;
      let paused = false;
      let frame = 0;
      let transition = [];
      const shouldMove = () => !paused && !reducedMotion.matches;

      function clearPosition() {
        if (frame) cancelAnimationFrame(frame);
        frame = 0;
        stage.style.removeProperty('--medieval-x');
        stage.style.removeProperty('--medieval-y');
      }

      function syncMotion() {
        hero.toggleAttribute('data-medieval-paused', !shouldMove());
        motionButton.hidden = reducedMotion.matches;
        motionButton.classList.toggle('is-paused', paused);
        motionLabel.textContent = paused ? 'Wznów animacje' : 'Wstrzymaj animacje';
        if (!shouldMove()) {
          clearPosition();
          transition.forEach(effect => effect.cancel());
        }
      }

      function loadLayer(chapter) {
        if (layers.has(chapter)) return layers.get(chapter);
        const template = [...depth.querySelectorAll('template')].find(node => node.dataset.medievalTemplate === chapter);
        const picture = template.content.firstElementChild.cloneNode(true);
        depth.append(picture);
        const loading = picture.querySelector('img').decode().then(() => picture, () => {
          picture.remove();
          layers.delete(chapter);
          return initial;
        });
        layers.set(chapter, loading);
        return loading;
      }

      controls.addEventListener('click', async event => {
        const button = event.target.closest('[data-medieval-chapter]');
        if (!button) return;
        const chapter = button.dataset.medievalChapter;
        selected = chapter;
        hero.dataset.medievalView = chapter;
        chapters.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        descriptions.forEach(item => { item.hidden = item.dataset.medievalDescription !== chapter; });
        const picture = await loadLayer(chapter);
        if (selected !== chapter || !hero.isConnected) return;

        depth.querySelectorAll('picture').forEach(item => item.classList.toggle('is-active', item === picture));
        stage.dataset.medievalScene = picture.dataset.medievalLayer;
        crests.forEach(item => item.classList.toggle('is-active', item.dataset.medievalCrest === chapter));
        if (shouldMove() && typeof light.animate === 'function') {
          transition.forEach(effect => effect.cancel());
          const description = descriptions.find(item => !item.hidden);
          transition = [
            light.animate([
              {opacity: 0, transform: 'translateX(38%)'},
              {opacity: .9, offset: .27},
              {opacity: 0, transform: 'translateX(-35%)'}
            ], {duration: 980, easing: 'ease-out'}),
            description.animate([
              {opacity: .42, transform: 'translateY(10px)'},
              {opacity: 1, transform: 'translateY(0)'}
            ], {duration: 440, easing: 'ease-out'})
          ];
        }
      });

      motionButton.addEventListener('click', () => {
        paused = !paused;
        syncMotion();
      });
      hero.addEventListener('pointermove', event => {
        if (event.pointerType !== 'mouse' || !shouldMove() || frame) return;
        frame = requestAnimationFrame(() => {
          frame = 0;
          const bounds = stage.getBoundingClientRect();
          if (!bounds.width || !bounds.height) return;
          stage.style.setProperty('--medieval-x', `${(event.clientX - bounds.left - bounds.width / 2) / bounds.width * 28}px`);
          stage.style.setProperty('--medieval-y', `${(event.clientY - bounds.top - bounds.height / 2) / bounds.height * 19}px`);
        });
      }, {passive: true});
      hero.addEventListener('pointerleave', clearPosition);

      controls.hidden = false;
      syncMotion();
      motionHandlers.set(stage, syncMotion);
      visibility?.observe(stage);
      hero.parentElement.querySelectorAll('.managed-home-section').forEach(section => {
        sectionEntrance?.observe(section);
      });
    });
  }

  reducedMotion.addEventListener('change', () => {
    document.querySelectorAll('[data-medieval-stage]').forEach(stage => motionHandlers.get(stage)?.());
  });
  document.addEventListener('htmx:beforeCleanupElement', event => {
    const element = event.detail.elt;
    if (element.matches('[data-medieval-stage]')) visibility?.unobserve(element);
    if (element.matches('.managed-home-section')) sectionEntrance?.unobserve(element);
  });
  document.addEventListener('htmx:afterSwap', init);
  init();
})();
