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

  const priceInput = document.querySelector('input[name="price"]');
  const pricePreview = document.querySelector('[data-price-preview]');
  if (priceInput && pricePreview) {
    const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    const updatePricePreview = function () {
      const raw = priceInput.value.trim().replace(',', '.');
      if (!raw) {
        pricePreview.textContent = 'O preço riscado será calculado automaticamente como 40% acima do preço atual.';
        return;
      }
      if (!/^\d{1,7}(?:\.\d{1,2})?$/.test(raw)) {
        pricePreview.textContent = 'Digite um valor como 57,00 para calcular o preço riscado.';
        return;
      }
      const cents = Math.round(Number(raw) * 100);
      const referenceCents = Math.floor(cents * 1.4 + 0.5);
      pricePreview.textContent = 'Preço riscado calculado: ' + currency.format(referenceCents / 100) + ' (40% acima).';
    };
    priceInput.addEventListener('input', updatePricePreview);
    updatePricePreview();
  }

  const preview = document.querySelector('[data-player-preview]');
  if (preview) {
    const colorInput = document.getElementById('player-color');
    const roundedInput = document.getElementById('player-rounded');
    const shadowInput = document.getElementById('player-shadow');
    const bigPlayInput = document.getElementById('player-big-play');
    const headlineInput = document.getElementById('player-headline');
    const widthInput = document.getElementById('player-width');
    const autoplayMutedInput = document.getElementById('player-autoplay-muted');
    const unmuteTextInput = document.getElementById('player-unmute-text');
    const overlayImageInput = document.getElementById('player-overlay-image');
    const removeOverlayImageInput = document.getElementById('remove-overlay-image');
    const previewHeadline = document.querySelector('[data-player-preview-headline]');
    const previewContent = preview.parentElement;
    const previewVideo = preview.querySelector('[data-player-preview-video]');
    const previewPlayButton = preview.querySelector('[data-player-preview-play]');
    const previewUnmuteOverlay = preview.querySelector('[data-preview-unmute]');
    const previewUnmuteCard = preview.querySelector('[data-preview-unmute-card]');
    const previewUnmuteImage = preview.querySelector('[data-preview-unmute-image]');
    const previewUnmuteIcon = preview.querySelector('[data-preview-unmute-icon]');
    const previewUnmuteText = preview.querySelector('[data-preview-unmute-text]');
    const previewUnmuteTitle = preview.querySelector('[data-preview-unmute-title]');
    const savedOverlayImage = previewUnmuteImage.getAttribute('src') || '';
    const overlayImageStatusImage = document.querySelector('[data-overlay-image-status-image]');
    const overlayImageStatusText = document.querySelector('[data-overlay-image-status-text]');
    let overlayImagePreviewUrl = '';

    function updatePreview() {
      preview.style.setProperty('--player-accent', colorInput.value);
      preview.classList.toggle('rounded', roundedInput.checked);
      preview.classList.toggle('shadow', shadowInput.checked);
      previewContent.style.setProperty('--player-width', widthInput.value + '%');
      previewHeadline.textContent = headlineInput.value.trim();
      previewHeadline.hidden = headlineInput.value.trim() === '';
      previewUnmuteTitle.textContent = previewVideo.paused ? 'Clique para começar' : 'Seu vídeo já começou';
      previewUnmuteText.textContent = unmuteTextInput.value.trim() || 'Clique para ouvir';
      previewUnmuteOverlay.hidden = !autoplayMutedInput.checked || !previewVideo.muted;
      previewPlayButton.hidden = !bigPlayInput.checked || !previewVideo.paused || !previewUnmuteOverlay.hidden;
    }

    function updateOverlayImage() {
      const selectedFile = overlayImageInput.files && overlayImageInput.files[0];
      if (overlayImagePreviewUrl) {
        URL.revokeObjectURL(overlayImagePreviewUrl);
        overlayImagePreviewUrl = '';
      }

      if (selectedFile) {
        overlayImagePreviewUrl = URL.createObjectURL(selectedFile);
        previewUnmuteImage.src = overlayImagePreviewUrl;
        previewUnmuteImage.hidden = false;
        overlayImageStatusImage.src = overlayImagePreviewUrl;
        overlayImageStatusImage.hidden = false;
        overlayImageStatusText.textContent = 'Prévia da nova imagem — salve para guardar.';
        if (removeOverlayImageInput) removeOverlayImageInput.checked = false;
      } else {
        if (savedOverlayImage) {
          previewUnmuteImage.src = savedOverlayImage;
          overlayImageStatusImage.src = savedOverlayImage;
        } else {
          previewUnmuteImage.removeAttribute('src');
          overlayImageStatusImage.removeAttribute('src');
        }
        previewUnmuteImage.hidden = !savedOverlayImage || Boolean(removeOverlayImageInput && removeOverlayImageInput.checked);
        overlayImageStatusImage.hidden = !savedOverlayImage || Boolean(removeOverlayImageInput && removeOverlayImageInput.checked);
        overlayImageStatusText.textContent = removeOverlayImageInput && removeOverlayImageInput.checked
          ? 'A imagem será removida ao salvar.'
          : savedOverlayImage ? 'Imagem salva.' : 'Nenhuma imagem salva.';
      }

      previewUnmuteCard.classList.toggle('has-image', !previewUnmuteImage.hidden);
      if (previewUnmuteIcon) previewUnmuteIcon.hidden = !previewUnmuteImage.hidden;
      updatePreview();
    }

    colorInput.addEventListener('input', updatePreview);
    roundedInput.addEventListener('change', updatePreview);
    shadowInput.addEventListener('change', updatePreview);
    bigPlayInput.addEventListener('change', updatePreview);
    headlineInput.addEventListener('input', updatePreview);
    unmuteTextInput.addEventListener('input', updatePreview);
    widthInput.addEventListener('change', updatePreview);
    overlayImageInput.addEventListener('change', updateOverlayImage);
    if (removeOverlayImageInput) {
      removeOverlayImageInput.addEventListener('change', updateOverlayImage);
    }
    previewPlayButton.addEventListener('click', function () {
      previewVideo.play().catch(function (error) {
        console.error('Unable to play the preview video.', error);
      });
    });
    previewUnmuteOverlay.addEventListener('click', function () {
      previewVideo.loop = false;
      previewVideo.currentTime = 0;
      previewVideo.muted = false;
      previewVideo.play().then(updatePreview).catch(function (error) {
        previewVideo.muted = true;
        previewVideo.loop = true;
        updatePreview();
        console.warn('Preview playback with sound was blocked.', error);
      });
    });
    autoplayMutedInput.addEventListener('change', function () {
      if (autoplayMutedInput.checked) {
        previewVideo.muted = true;
        previewVideo.loop = true;
        previewVideo.play().catch(function (error) {
          console.warn('Muted autoplay in the preview was blocked.', error);
        });
      } else {
        previewVideo.loop = false;
        previewVideo.pause();
        previewVideo.muted = false;
      }
      updatePreview();
    });
    previewVideo.addEventListener('play', updatePreview);
    previewVideo.addEventListener('pause', updatePreview);
    previewVideo.addEventListener('ended', updatePreview);
    previewVideo.addEventListener('volumechange', updatePreview);

    if (autoplayMutedInput.checked) {
      previewVideo.muted = true;
      previewVideo.loop = true;
      previewVideo.play().catch(function (error) {
        console.warn('Muted autoplay in the preview was blocked.', error);
      });
    }
    updateOverlayImage();
    updatePreview();
  }
})();
