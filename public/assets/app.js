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
})();
