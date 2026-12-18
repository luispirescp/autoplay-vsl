(function () {
  document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', async function () {
      const text = button.getAttribute('data-copy') || '';
      try {
        await navigator.clipboard.writeText(text);
      } catch (_) {
        const input = document.createElement('textarea');
        input.value = text;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        input.remove();
      }
      const original = button.textContent;
      button.textContent = 'Copiado!';
      setTimeout(function () { button.textContent = original; }, 1600);
    });
  });

  const videoInput = document.getElementById('video-input');
  const uploadName = document.getElementById('upload-name');
  if (videoInput && uploadName) {
    videoInput.addEventListener('change', function () {
      if (videoInput.files && videoInput.files[0]) {
        uploadName.textContent = videoInput.files[0].name;
      }
    });
  }

  const preview = document.querySelector('[data-player-preview]');
  if (preview) {
    const colorInput = document.getElementById('player-color');
    const roundedInput = document.getElementById('player-rounded');
    const shadowInput = document.getElementById('player-shadow');
    const bigPlayInput = document.getElementById('player-big-play');
    const headlineInput = document.getElementById('player-headline');
    const widthInput = document.getElementById('player-width');
    const previewHeadline = document.querySelector('[data-player-preview-headline]');
    const previewContent = preview.parentElement;
    const previewVideo = preview.querySelector('[data-player-preview-video]');
    const previewPlayButton = preview.querySelector('[data-player-preview-play]');

    function updatePreview() {
      preview.style.setProperty('--player-accent', colorInput.value);
      preview.classList.toggle('rounded', roundedInput.checked);
      preview.classList.toggle('shadow', shadowInput.checked);
      previewContent.style.setProperty('--player-width', widthInput.value + '%');
      previewPlayButton.hidden = !bigPlayInput.checked || !previewVideo.paused;
      previewHeadline.textContent = headlineInput.value.trim();
      previewHeadline.hidden = headlineInput.value.trim() === '';
    }

    colorInput.addEventListener('input', updatePreview);
    roundedInput.addEventListener('change', updatePreview);
    shadowInput.addEventListener('change', updatePreview);
    bigPlayInput.addEventListener('change', updatePreview);
    headlineInput.addEventListener('input', updatePreview);
    widthInput.addEventListener('change', updatePreview);
    previewPlayButton.addEventListener('click', function () {
      previewVideo.play().catch(function (error) {
        console.error('Unable to play the preview video.', error);
      });
    });
    previewVideo.addEventListener('play', updatePreview);
    previewVideo.addEventListener('pause', updatePreview);
    previewVideo.addEventListener('ended', updatePreview);
    updatePreview();
  }
})();
