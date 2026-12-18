(function () {
  if (!window.AUTOPLAYER) return;

  const video = document.getElementById('vsl');
  if (!video) return;

  const bigPlayButton = document.getElementById('big-play-button');
  if (bigPlayButton) {
    function updateBigPlayButton() {
      bigPlayButton.hidden = !video.paused;
    }

    bigPlayButton.addEventListener('click', function () {
      video.play().catch(function (error) {
        console.error('Unable to play the VSL.', error);
      });
    });
    video.addEventListener('play', updateBigPlayButton);
    video.addEventListener('pause', updateBigPlayButton);
    video.addEventListener('ended', updateBigPlayButton);
    updateBigPlayButton();
  }

  let sessionId = localStorage.getItem('ap_session_id');
  if (!sessionId) {
    sessionId = (crypto.randomUUID ? crypto.randomUUID() : Math.random().toString(36).slice(2));
    localStorage.setItem('ap_session_id', sessionId);
  }

  const sent = new Set();
  let lastHeartbeat = 0;
  let trackingStarted = !window.AUTOPLAYER.autoplayMuted;

  function send(eventType, position, duration) {
    fetch('/api/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        campaign_id: window.AUTOPLAYER.campaignId,
        session_id: sessionId,
        event_type: eventType,
        position_seconds: Math.round(position || 0),
        duration_seconds: Math.round(duration || 0)
      }),
      keepalive: true
    }).catch(function () {});
  }

  const unmuteOverlay = document.getElementById('unmute-overlay');
  const unmuteTitle = unmuteOverlay ? unmuteOverlay.querySelector('[data-unmute-title]') : null;
  if (unmuteOverlay) {
    unmuteOverlay.addEventListener('click', function () {
      video.loop = false;
      video.currentTime = 0;
      video.muted = false;
      trackingStarted = true;
      ['quarter', 'half', 'three_quarters', 'complete'].forEach(function (eventType) {
        sent.delete(eventType);
      });
      lastHeartbeat = 0;
      send('unmute_click', 0, video.duration);

      video.play().then(function () {
        unmuteOverlay.hidden = true;
      }).catch(function (error) {
        trackingStarted = false;
        video.muted = true;
        video.loop = true;
        if (unmuteTitle) unmuteTitle.textContent = 'Clique para começar';
        video.play().catch(function (mutedError) {
          console.warn('Muted playback could not resume after the sound prompt was blocked.', mutedError);
        });
        console.error('Unable to start the VSL with sound.', error);
      });
    });
  }

  const checkoutCta = document.getElementById('checkout-cta');
  if (checkoutCta && window.AUTOPLAYER.checkoutUrl) {
    checkoutCta.addEventListener('click', function () {
      send('checkout_click', video.currentTime, video.duration);
    });

    try {
      const checkoutUrl = new URL(window.AUTOPLAYER.checkoutUrl);
      new URLSearchParams(window.location.search).forEach(function (value, key) {
        checkoutUrl.searchParams.set(key, value);
      });
      checkoutCta.href = checkoutUrl.toString();
    } catch (error) {
      console.error('Invalid checkout URL configured for campaign.', error);
    }
  }

  video.addEventListener('play', function () {
    if (unmuteTitle) unmuteTitle.textContent = 'Seu vídeo já começou';
    if (!sent.has('play')) {
      send('play', video.currentTime, video.duration);
      sent.add('play');
    }
  });

  video.addEventListener('pause', function () {
    if (trackingStarted && !video.ended) send('pause', video.currentTime, video.duration);
  });

  video.addEventListener('timeupdate', function () {
    if (!trackingStarted) return;

    const duration = video.duration || 0;
    const progress = duration ? video.currentTime / duration : 0;
    const stages = [
      ['quarter', 0.25],
      ['half', 0.50],
      ['three_quarters', 0.75]
    ];
    stages.forEach(function (stage) {
      if (progress >= stage[1] && !sent.has(stage[0])) {
        send(stage[0], video.currentTime, duration);
        sent.add(stage[0]);
      }
    });

    if (progress > 0.98 && !sent.has('complete')) {
      send('complete', video.currentTime, duration);
      sent.add('complete');
    }
  });

  setInterval(function () {
    if (trackingStarted && !video.paused) {
      const now = Date.now();
      if (now - lastHeartbeat > 30000) {
        send('heartbeat', video.currentTime, video.duration);
        lastHeartbeat = now;
      }
    }
  }, 5000);

  if (window.AUTOPLAYER.autoplayMuted) {
    video.muted = true;
    video.loop = true;
    video.play().catch(function (error) {
      if (unmuteTitle) unmuteTitle.textContent = 'Clique para começar';
      console.warn('Muted autoplay was blocked; waiting for the visitor to click the sound prompt.', error);
    });
  }
})();
