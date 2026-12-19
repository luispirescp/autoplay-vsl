(function () {
  if (!window.AUTOPLAYER) return;

  const video = document.getElementById('vsl');
  if (!video) return;

  const frame = video.parentElement;
  const controls = frame.querySelector('[data-player-controls]');
  const playButton = frame.querySelector('[data-player-play]');
  const backButton = frame.querySelector('[data-player-back]');
  const forwardButton = frame.querySelector('[data-player-forward]');
  const speedInput = frame.querySelector('[data-player-speed]');
  const pipButton = frame.querySelector('[data-player-pip]');
  const captionsButton = frame.querySelector('[data-player-captions]');
  const muteButton = frame.querySelector('[data-player-mute]');
  const volumeInput = frame.querySelector('[data-player-volume]');
  const seekInput = frame.querySelector('[data-player-seek]');
  const currentTimeLabel = frame.querySelector('[data-player-current-time]');
  const durationLabel = frame.querySelector('[data-player-duration]');
  const fullscreenButton = frame.querySelector('[data-player-fullscreen]');
  const bigPlayButton = document.getElementById('big-play-button');
  const resumeOverlay = document.getElementById('resume-overlay');
  const unmuteOverlay = document.getElementById('unmute-overlay');
  const unmuteTitle = unmuteOverlay ? unmuteOverlay.querySelector('[data-unmute-title]') : null;

  if (controls) {
    video.controls = false;
    controls.hidden = false;
  }

  let controlsTimer = 0;
  function showControls() {
    frame.classList.remove('controls-hidden');
    window.clearTimeout(controlsTimer);
    if (!video.paused) {
      controlsTimer = window.setTimeout(function () {
        if (!controls || !controls.contains(document.activeElement)) {
          frame.classList.add('controls-hidden');
        }
      }, 3000);
    }
  }

  function keepControlsVisible() {
    frame.classList.remove('controls-hidden');
    window.clearTimeout(controlsTimer);
  }

  function formatTime(seconds) {
    if (!Number.isFinite(seconds) || seconds < 0) return '00:00';
    const totalSeconds = Math.floor(seconds);
    const minutes = Math.floor(totalSeconds / 60);
    const remainingSeconds = totalSeconds % 60;
    return String(minutes).padStart(2, '0') + ':' + String(remainingSeconds).padStart(2, '0');
  }

  function updateCaptionsButton() {
    if (!captionsButton) return;
    const tracks = Array.from(video.textTracks || []);
    const captionsTrack = tracks.find(function (track) {
      return track.kind === 'captions' || track.kind === 'subtitles';
    });
    captionsButton.hidden = !captionsTrack;
    if (captionsTrack) {
      const enabled = captionsTrack.mode === 'showing';
      captionsButton.textContent = enabled ? 'CC ✓' : 'CC';
      captionsButton.setAttribute('aria-label', enabled ? 'Desativar legendas' : 'Ativar legendas');
    }
  }

  function updatePlaybackControls() {
    const isPaused = video.paused || video.ended;
    if (playButton) {
      playButton.textContent = isPaused ? '▶' : '❚❚';
      playButton.setAttribute('aria-label', isPaused ? 'Reproduzir' : 'Pausar');
    }
    if (bigPlayButton) bigPlayButton.hidden = !video.paused;
    if (muteButton) {
      const isMuted = video.muted || video.volume === 0;
      muteButton.textContent = isMuted ? '🔇' : '🔊';
      muteButton.setAttribute('aria-label', isMuted ? 'Ativar áudio' : 'Silenciar');
    }
    if (volumeInput) volumeInput.value = String(video.volume);
    if (speedInput) speedInput.value = String(video.playbackRate);
    if (fullscreenButton) {
      const isFullscreen = document.fullscreenElement === frame;
      fullscreenButton.setAttribute('aria-label', isFullscreen ? 'Sair da tela cheia' : 'Tela cheia');
      fullscreenButton.textContent = isFullscreen ? '×' : '⛶';
    }
  }

  function updateTimeline() {
    const currentTime = video.currentTime || 0;
    const duration = Number.isFinite(video.duration) ? video.duration : 0;
    if (currentTimeLabel) currentTimeLabel.textContent = formatTime(currentTime);
    if (durationLabel) durationLabel.textContent = formatTime(duration);
    if (seekInput) {
      seekInput.value = duration > 0 ? String(Math.round(currentTime / duration * 1000)) : '0';
      seekInput.disabled = duration <= 0;
      seekInput.setAttribute('aria-valuetext', formatTime(currentTime) + ' / ' + (duration > 0 ? formatTime(duration) : '--:--'));
    }
  }

  function seekBy(offset) {
    const duration = Number.isFinite(video.duration) ? video.duration : Infinity;
    video.currentTime = Math.max(0, Math.min(duration, (video.currentTime || 0) + offset));
    lastTrackedPosition = video.currentTime;
    updateTimeline();
    if (trackingStarted) send('seeked', video.currentTime, video.duration);
  }

  function togglePlayback() {
    if (video.paused || video.ended) {
      if (video.ended) video.currentTime = 0;
      video.play().catch(function (error) {
        console.error('Unable to play the VSL.', error);
      });
    } else {
      video.pause();
    }
  }

  if (controls) {
    frame.addEventListener('pointermove', showControls);
    frame.addEventListener('pointerdown', showControls);
    frame.addEventListener('focusin', keepControlsVisible);
    frame.addEventListener('focusout', function () {
      window.setTimeout(showControls, 0);
    });
  }

  if (playButton) playButton.addEventListener('click', togglePlayback);
  if (backButton) backButton.addEventListener('click', function () { seekBy(-10); });
  if (forwardButton) forwardButton.addEventListener('click', function () { seekBy(10); });
  if (speedInput) {
    speedInput.addEventListener('change', function () {
      const speed = Number(speedInput.value);
      if ([1, 1.25, 1.5, 2].includes(speed)) video.playbackRate = speed;
    });
  }
  if (captionsButton) {
    captionsButton.hidden = true;
    captionsButton.addEventListener('click', function () {
      const captionsTrack = Array.from(video.textTracks || []).find(function (track) {
        return track.kind === 'captions' || track.kind === 'subtitles';
      });
      if (captionsTrack) {
        captionsTrack.mode = captionsTrack.mode === 'showing' ? 'disabled' : 'showing';
        updateCaptionsButton();
      }
    });
    video.addEventListener('loadedmetadata', updateCaptionsButton);
  }
  if (pipButton) {
    const supportsPictureInPicture = Boolean(document.pictureInPictureEnabled && video.requestPictureInPicture)
      || Boolean(video.webkitSupportsPresentationMode && video.webkitSupportsPresentationMode('picture-in-picture'));
    pipButton.hidden = !supportsPictureInPicture;
    pipButton.addEventListener('click', function () {
      if (document.pictureInPictureElement === video) {
        document.exitPictureInPicture().catch(function (error) { console.error('Unable to exit picture-in-picture.', error); });
      } else if (video.requestPictureInPicture) {
        video.requestPictureInPicture().catch(function (error) { console.error('Unable to enter picture-in-picture.', error); });
      } else if (video.webkitSetPresentationMode) {
        video.webkitSetPresentationMode(video.webkitPresentationMode === 'picture-in-picture' ? 'inline' : 'picture-in-picture');
      }
    });
    video.addEventListener('enterpictureinpicture', function () { pipButton.setAttribute('aria-label', 'Sair do Picture-in-Picture'); });
    video.addEventListener('leavepictureinpicture', function () { pipButton.setAttribute('aria-label', 'Picture-in-Picture'); });
  }
  if (bigPlayButton) bigPlayButton.addEventListener('click', togglePlayback);
  video.addEventListener('click', togglePlayback);
  video.addEventListener('contextmenu', function (event) {
    event.preventDefault();
  });
  if (muteButton) {
    muteButton.addEventListener('click', function () {
      if (video.muted || video.volume === 0) {
        if (video.volume === 0) video.volume = 0.5;
        video.muted = false;
      } else {
        video.muted = true;
      }
      updatePlaybackControls();
    });
  }
  if (volumeInput) {
    volumeInput.addEventListener('input', function () {
      video.volume = Number(volumeInput.value);
      video.muted = video.volume === 0;
      updatePlaybackControls();
    });
  }
  if (seekInput) {
    seekInput.addEventListener('input', function () {
      if (!Number.isFinite(video.duration) || video.duration <= 0) return;
      video.currentTime = Number(seekInput.value) / 1000 * video.duration;
      updateTimeline();
    });
    seekInput.addEventListener('change', function () {
      if (trackingStarted && Number.isFinite(video.duration) && video.duration > 0) {
        send('seeked', video.currentTime, video.duration);
      }
    });
  }
  if (fullscreenButton) {
    fullscreenButton.addEventListener('click', function () {
      if (document.fullscreenElement) {
        document.exitFullscreen().catch(function (error) {
          console.error('Unable to exit fullscreen.', error);
        });
      } else if (frame.requestFullscreen) {
        frame.requestFullscreen().catch(function (error) {
          console.error('Unable to enter fullscreen.', error);
        });
      } else if (video.webkitEnterFullscreen) {
        video.webkitEnterFullscreen();
      }
    });
    document.addEventListener('fullscreenchange', updatePlaybackControls);
  }
  video.addEventListener('keydown', function (event) {
    if (event.altKey || event.ctrlKey || event.metaKey) return;
    if (event.key === ' ' || event.key.toLowerCase() === 'k') {
      event.preventDefault();
      togglePlayback();
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      seekBy(event.key === 'ArrowLeft' ? -10 : 10);
    } else if (event.key.toLowerCase() === 'm') {
      video.muted = !video.muted;
      updatePlaybackControls();
    } else if (event.key.toLowerCase() === 'f' && fullscreenButton) {
      fullscreenButton.click();
    }
  });

  let sessionId = localStorage.getItem('ap_session_id');
  if (!sessionId) {
    sessionId = (crypto.randomUUID ? crypto.randomUUID() : Math.random().toString(36).slice(2));
    localStorage.setItem('ap_session_id', sessionId);
  }

  const sent = new Set();
  let lastHeartbeat = 0;
  let trackingStarted = !window.AUTOPLAYER.autoplayMuted;
  let playbackStarted = false;
  let lastTrackedPosition = video.currentTime || 0;
  const progressKey = 'ap_playback_progress_' + Number(window.AUTOPLAYER.campaignId);
  let progressRestored = false;
  let lastSavedProgress = 0;

  function savePlaybackProgress(force) {
    if (!trackingStarted || !Number.isFinite(video.duration) || video.duration <= 0) return;
    const position = Math.floor(video.currentTime || 0);
    try {
      if (video.ended || position < 5 || video.duration - position < 5) {
        localStorage.removeItem(progressKey);
        lastSavedProgress = 0;
      } else if (force || Math.abs(position - lastSavedProgress) >= 5) {
        localStorage.setItem(progressKey, String(position));
        lastSavedProgress = position;
      }
    } catch (error) {
      // Playback continues if browser storage is unavailable.
    }
  }

  function getSavedPlaybackPosition() {
    if (!Number.isFinite(video.duration) || video.duration <= 0) return 0;
    try {
      const savedPosition = Number(localStorage.getItem(progressKey));
      return Number.isFinite(savedPosition) && savedPosition >= 5 && savedPosition < video.duration - 5 ? savedPosition : 0;
    } catch (error) {
      return 0;
    }
  }

  function restorePlaybackProgress() {
    if (progressRestored || window.AUTOPLAYER.autoplayMuted || !Number.isFinite(video.duration) || video.duration <= 0) return;
    progressRestored = true;
    const savedPosition = getSavedPlaybackPosition();
    try {
      if (savedPosition > 0) {
        video.currentTime = savedPosition;
        lastTrackedPosition = savedPosition;
        lastSavedProgress = savedPosition;
        updateTimeline();
        if (resumeOverlay) resumeOverlay.hidden = false;
      } else {
        localStorage.removeItem(progressKey);
      }
    } catch (error) {
      // Playback starts normally if browser storage is unavailable.
    }
  }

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

  const checkoutCta = document.getElementById('checkout-cta');
  const checkoutOffer = document.getElementById('checkout-offer');
  const ctaDelaySeconds = Math.max(0, Number(window.AUTOPLAYER.ctaDelaySeconds) || 0);
  let ctaViewed = false;
  function revealCheckoutCta() {
    if (!checkoutCta || ctaViewed || (ctaDelaySeconds > 0 && !trackingStarted) || video.currentTime < ctaDelaySeconds) return;
    if (checkoutOffer) checkoutOffer.hidden = false;
    checkoutCta.hidden = false;
    checkoutCta.style.removeProperty('display');
    ctaViewed = true;
    send('cta_view', video.currentTime, video.duration);
  }

  if (checkoutCta) {
    if (checkoutOffer) checkoutOffer.hidden = ctaDelaySeconds > 0;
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

    revealCheckoutCta();
  }

  if (unmuteOverlay) {
    unmuteOverlay.addEventListener('click', function () {
      video.loop = false;
      const savedPosition = getSavedPlaybackPosition();
      video.currentTime = savedPosition;
      lastTrackedPosition = savedPosition;
      video.muted = false;
      trackingStarted = true;
      ['quarter', 'half', 'three_quarters', 'complete'].forEach(function (eventType) {
        sent.delete(eventType);
      });
      lastHeartbeat = 0;
      send('unmute_click', savedPosition, video.duration);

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

  let wasPlayingWhenHidden = false;
  if (resumeOverlay) {
    resumeOverlay.addEventListener('click', function () {
      resumeOverlay.hidden = true;
      video.play().catch(function (error) {
        resumeOverlay.hidden = false;
        console.error('Unable to resume the VSL.', error);
      });
    });
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        wasPlayingWhenHidden = !video.paused && !video.ended;
        if (wasPlayingWhenHidden) video.pause();
      } else if (wasPlayingWhenHidden) {
        resumeOverlay.hidden = false;
        wasPlayingWhenHidden = false;
        keepControlsVisible();
      }
    });
  }

  video.addEventListener('play', function () {
    if (unmuteTitle) unmuteTitle.textContent = 'Seu vídeo já começou';
    if (resumeOverlay) resumeOverlay.hidden = true;
    if (!playbackStarted) {
      send('play', video.currentTime, video.duration);
      playbackStarted = true;
    } else if (trackingStarted) {
      send('resume', video.currentTime, video.duration);
    }
    updatePlaybackControls();
    showControls();
  });

  video.addEventListener('pause', function () {
    if (trackingStarted && !video.ended) send('pause', video.currentTime, video.duration);
    savePlaybackProgress(true);
    updatePlaybackControls();
    keepControlsVisible();
  });

  video.addEventListener('seeking', function () {
    frame.classList.add('is-seeking');
  });
  video.addEventListener('seeked', function () {
    frame.classList.remove('is-seeking');
    lastTrackedPosition = video.currentTime;
    updateTimeline();
    savePlaybackProgress(true);
  });

  video.addEventListener('timeupdate', function () {
    revealCheckoutCta();
    updateTimeline();
    savePlaybackProgress(false);
    if (!trackingStarted || video.seeking) return;

    const duration = Number.isFinite(video.duration) ? video.duration : 0;
    const currentPosition = video.currentTime;
    if (duration > 0 && currentPosition >= lastTrackedPosition) {
      const previousPosition = lastTrackedPosition;
      const stages = [
        ['quarter', 0.25],
        ['half', 0.50],
        ['three_quarters', 0.75],
        ['complete', 0.98]
      ];
      stages.forEach(function (stage) {
        const threshold = duration * stage[1];
        if (previousPosition < threshold && currentPosition >= threshold && !sent.has(stage[0])) {
          send(stage[0], currentPosition, duration);
          sent.add(stage[0]);
        }
      });
    }
    lastTrackedPosition = currentPosition;
  });

  video.addEventListener('loadedmetadata', function () {
    updateTimeline();
    restorePlaybackProgress();
  });
  video.addEventListener('durationchange', updateTimeline);
  video.addEventListener('volumechange', updatePlaybackControls);
  video.addEventListener('ended', function () {
    savePlaybackProgress(true);
    updatePlaybackControls();
    keepControlsVisible();
  });
  window.addEventListener('pagehide', function () {
    savePlaybackProgress(true);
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

  updateTimeline();
  restorePlaybackProgress();
  updatePlaybackControls();
})();
