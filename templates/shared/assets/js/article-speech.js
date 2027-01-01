(() => {
  'use strict';

  const speech = typeof window.SpeechSynthesisUtterance === 'function' ? window.speechSynthesis : null;
  const key = Symbol.for('miniportal.article-speech');
  if (window[key]) {
    window[key]();
    return;
  }

  const initialized = new WeakSet();
  let active = null;
  let activeAudio = null;

  function stopAudio() {
    activeAudio?.pause();
    activeAudio = null;
  }

  function articleChunks(header) {
    const section = header.parentElement.querySelector(':scope > [data-document-header] ~ section');
    const content = section?.querySelector('.rich-content')?.cloneNode(true);
    const title = header.dataset.shareTitle;
    if (!content) return [];

    content.querySelectorAll('pre, .code-example, [hidden], [aria-hidden="true"]').forEach(node => node.remove());
    content.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, blockquote, div, figcaption, summary, tr, br').forEach(node => node.before('\n'));
    content.querySelectorAll('th, td').forEach(node => node.before(' '));

    // Keep utterances short for speech engines that cut off long text.
    return [title, ...content.textContent.split('\n')].flatMap(text =>
      text.trim().replace(/\s+/g, ' ').match(/.{1,220}(?:\s+|$)|\S{1,220}/gu)?.map(part => part.trim()) ?? []
    );
  }

  function render({button, stop, status}, mode = 'idle', message = '') {
    button.textContent = {idle: 'Posłuchaj', playing: 'Pauza', paused: 'Wznów'}[mode];
    if (mode === 'idle' && document.activeElement === stop) button.focus();
    stop.hidden = mode === 'idle';
    status.textContent = message;
  }

  function reset(message = '') {
    if (!active) return;
    const state = active;
    active = null;
    if (state.utterance) speech.cancel();
    render(state, 'idle', message);
  }

  function speakNext(state) {
    if (state.index >= state.chunks.length) {
      reset();
      return;
    }

    const start = state.offset;
    const utterance = new SpeechSynthesisUtterance(state.chunks[state.index].slice(start));
    state.utterance = utterance;
    utterance.lang = state.voice.lang;
    utterance.voice = state.voice;
    const isCurrent = () => active === state && state.utterance === utterance;
    utterance.onboundary = event => {
      if (isCurrent() && event.name === 'word') state.offset = start + event.charIndex;
    };
    utterance.onend = () => {
      if (!isCurrent()) return;
      state.utterance = null;
      state.index++;
      state.offset = 0;
      if (state.header.isConnected) speakNext(state);
      else reset();
    };
    utterance.onerror = () => {
      if (!isCurrent()) return;
      state.utterance = null;
      reset('Nie udało się odczytać artykułu. Spróbuj ponownie.');
    };
    speech.speak(utterance);
  }

  function init() {
    if (active && !active.header.isConnected) reset();
    if (activeAudio && !activeAudio.isConnected) stopAudio();
    document.querySelectorAll('[data-article-speech]').forEach(button => {
      if (initialized.has(button)) return;
      initialized.add(button);
      const header = button.closest('[data-document-header]');
      const stop = header.querySelector('[data-article-speech-stop]');
      const status = header.querySelector('[data-article-speech-status]');
      const audio = header.querySelector('[data-article-narration]');
      const controls = {header, button, stop, status};
      let audioAvailable = audio !== null;
      render(controls);
      button.hidden = !audioAvailable && !speech;

      function audioUnavailable() {
        if (!audioAvailable) return;
        audioAvailable = false;
        if (activeAudio === audio) stopAudio();
        const restoreFocus = document.activeElement === audio;
        audio.hidden = true;
        button.hidden = !speech;
        render(controls, 'idle', speech
          ? 'Nie udało się odtworzyć nagrania. Użyj lektora przeglądarki.'
          : 'Nie udało się odtworzyć nagrania.');
        if (speech) {
          button.textContent = 'Posłuchaj z lektorem';
          if (restoreFocus) button.focus();
        }
      }

      if (audio) {
        audio.hidden = true;
        audio.addEventListener('error', audioUnavailable);
        audio.addEventListener('play', () => {
          reset();
          if (activeAudio !== audio) stopAudio();
          activeAudio = audio;
        });
      }

      button.addEventListener('click', () => {
        if (audioAvailable) {
          reset();
          stopAudio();
          activeAudio = audio;
          audio.hidden = false;
          button.hidden = true;
          audio.focus();
          audio.play().catch(error => {
            if (error.name !== 'AbortError' && error.name !== 'NotAllowedError') audioUnavailable();
          });
          return;
        }
        if (!speech) return;
        stopAudio();
        if (active?.button === button) {
          if (active.utterance) {
            // Some engines don't support resume. Restart from the last word they reported.
            active.utterance = null;
            speech.cancel();
            render(active, 'paused', 'Odczyt wstrzymany.');
          } else {
            render(active, 'playing', 'Odczytywanie artykułu.');
            speakNext(active);
          }
          return;
        }

        reset();
        const language = button.dataset.articleSpeech.toLowerCase().split(/[-_]/, 1)[0];
        const voices = speech.getVoices().filter(voice => voice.lang.toLowerCase().split(/[-_]/, 1)[0] === language);
        const voice = voices.find(item => item.localService && item.default)
          ?? voices.find(item => item.localService) ?? voices.find(item => item.default) ?? voices[0];
        if (!voice) {
          render(controls, 'idle', 'W przeglądarce nie ma dostępnego głosu w języku artykułu.');
          return;
        }
        const chunks = articleChunks(header);
        if (!chunks.length) {
          render(controls, 'idle', 'Brak treści do odczytania.');
          return;
        }
        active = {...controls, voice, chunks, index: 0, offset: 0, utterance: null};
        render(active, 'playing', 'Odczytywanie artykułu.');
        speakNext(active);
      });
      stop.addEventListener('click', () => {
        if (active?.button === button) reset('Odczyt zatrzymany.');
      });
    });
  }

  window[key] = init;
  speech?.getVoices(); // Start asynchronous voice discovery before the first click.
  init();
  document.addEventListener('htmx:afterSwap', init);
  document.addEventListener('htmx:historyRestore', init);
  window.addEventListener('pagehide', () => {
    reset();
    stopAudio();
  });
})();
