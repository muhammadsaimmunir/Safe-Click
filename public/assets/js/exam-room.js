(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const bootstrapEl = document.getElementById('scExamBootstrap');
    if (!bootstrapEl) return;

    const config = JSON.parse(bootstrapEl.textContent);
    const endpoints = config.endpoints;
    const state = {
      payload: config.payload,
      currentIndex: 0,
      remainingSeconds: Number(config.payload.remaining_seconds || 0),
      lastTickAt: performance.now(),
      dirtyMap: {},
      inFlight: false,
      submitted: false,
      queueKey: 'safeclick_offline_queue_' + config.payload.attempt_id,
      secureMode: Boolean(config.payload.secure_mode_enabled),
      restrictCopyPaste: Boolean(config.payload.restrict_copy_paste),
      restrictContextMenu: Boolean(config.payload.restrict_context_menu),
      countdownSeconds: Math.max(3, Number(config.payload.interruption_countdown_seconds || 10)),
      hasEnteredFullscreen: false,
      fullscreenFallbackAccepted: false,
      interruptionActive: false,
      interruptCountdownTimer: null,
    };

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const el = {
      examShell: document.querySelector('.sc-exam-shell'),
      timerDisplay: document.getElementById('scTimerDisplay'),
      timerBox: document.getElementById('scTimerBox'),
      autosaveStatus: document.getElementById('scAutosaveStatus'),
      networkStatus: document.getElementById('scNetworkStatus'),
      qIndexLabel: document.getElementById('scQuestionIndexLabel'),
      qTypeBadge: document.getElementById('scQuestionTypeBadge'),
      qMarksBadge: document.getElementById('scQuestionMarksBadge'),
      qStem: document.getElementById('scQuestionStem'),
      responseContainer: document.getElementById('scResponseContainer'),
      markReviewBtn: document.getElementById('scMarkReviewBtn'),
      markReviewLabel: document.getElementById('scMarkReviewLabel'),
      prevBtn: document.getElementById('scPrevBtn'),
      nextBtn: document.getElementById('scNextBtn'),
      progressCounter: document.getElementById('scProgressCounter'),
      progressBar: document.getElementById('scProgressBar'),
      grid: document.getElementById('scQuestionGrid'),
      openSubmitBtn: document.getElementById('scOpenSubmitModalBtn'),
      confirmAnswered: document.getElementById('scConfirmAnswered'),
      confirmUnanswered: document.getElementById('scConfirmUnanswered'),
      confirmReview: document.getElementById('scConfirmReview'),
      finalSubmitForm: document.getElementById('scFinalSubmitForm'),
      gateOverlay: document.getElementById('scFullscreenGateOverlay'),
      gateDesc: document.getElementById('scGateDescription'),
      gateWarning: document.getElementById('scGateWarning'),
      gateEnterBtn: document.getElementById('scGateEnterFullscreenBtn'),
      gateFallbackBtn: document.getElementById('scGateContinueFallbackBtn'),
      interruptOverlay: document.getElementById('scInterruptionOverlay'),
      interruptCountdown: document.getElementById('scInterruptCountdown'),
      interruptError: document.getElementById('scInterruptError'),
      returnFullscreenBtn: document.getElementById('scReturnFullscreenBtn'),
    };

    function createClientEventId() {
      if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
      }
      return 'evt_' + Date.now() + '_' + Math.random().toString(16).slice(2, 10);
    }

    async function sendTelemetryEvent(eventType, details) {
      if (!endpoints.events || state.submitted) return null;
      if (navigator.onLine === false && eventType !== 'network_reconnected') return null;

      try {
        const resp = await fetch(endpoints.events, {
          method: 'POST',
          keepalive: true,
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
          },
          body: JSON.stringify({
            event_type: eventType,
            client_event_id: createClientEventId(),
            details: details || {},
          }),
        });

        if (resp.status === 409) {
          const data = await resp.json();
          if (data.redirect_url) {
            window.location.href = data.redirect_url;
          }
          return null;
        }

        if (!resp.ok) return null;
        const data = await resp.json();
        if (typeof data.remaining_seconds === 'number') {
          state.remainingSeconds = data.remaining_seconds;
          state.lastTickAt = performance.now();
        }
        return data;
      } catch (e) {
        return null;
      }
    }

    function setWorkspaceLocked(locked) {
      if (!el.examShell) return;
      el.examShell.inert = locked;
      el.examShell.setAttribute('aria-hidden', locked ? 'true' : 'false');
    }

    function showOverlay(node) {
      if (!node) return;
      node.classList.remove('d-none');
      node.classList.add('d-flex');
    }

    function hideOverlay(node) {
      if (!node) return;
      node.classList.add('d-none');
      node.classList.remove('d-flex');
    }

    function startInterruptionOverlay() {
      if (!state.secureMode || state.interruptionActive || state.submitted || state.fullscreenFallbackAccepted) {
        return;
      }
      state.interruptionActive = true;
      setWorkspaceLocked(true);
      showOverlay(el.interruptOverlay);

      if (el.interruptError) {
        el.interruptError.classList.add('d-none');
        el.interruptError.textContent = '';
      }

      let remaining = state.countdownSeconds;
      el.interruptCountdown.textContent = '00:' + String(remaining).padStart(2, '0');
      el.returnFullscreenBtn.disabled = true;

      clearInterval(state.interruptCountdownTimer);
      state.interruptCountdownTimer = setInterval(function () {
        remaining = Math.max(0, remaining - 1);
        el.interruptCountdown.textContent = '00:' + String(remaining).padStart(2, '0');
        if (remaining <= 0) {
          clearInterval(state.interruptCountdownTimer);
          el.returnFullscreenBtn.disabled = false;
        }
      }, 1000);
    }

    function handleUnsupportedFullscreen(reasonText) {
      if (el.gateWarning) {
        el.gateWarning.textContent = reasonText;
        el.gateWarning.classList.remove('d-none');
      }
      if (el.gateFallbackBtn) {
        el.gateFallbackBtn.classList.remove('d-none');
      }
    }

    function initSecureExamMode() {
      if (!state.secureMode) return;

      const fullscreenSupported = Boolean(
        document.fullscreenEnabled && document.documentElement && typeof document.documentElement.requestFullscreen === 'function'
      );

      if (!fullscreenSupported) {
        setWorkspaceLocked(true);
        showOverlay(el.gateOverlay);
        if (el.gateEnterBtn) el.gateEnterBtn.classList.add('d-none');
        handleUnsupportedFullscreen('Your browser or device does not support the Fullscreen API. This has been recorded transparently.');
        sendTelemetryEvent('fullscreen_unsupported', { fullscreen_supported: false });
      } else if (!document.fullscreenElement) {
        setWorkspaceLocked(true);
        showOverlay(el.gateOverlay);
      } else {
        state.hasEnteredFullscreen = true;
        sendTelemetryEvent('fullscreen_entered', { fullscreen_supported: true });
      }

      if (el.gateEnterBtn) {
        el.gateEnterBtn.addEventListener('click', async function () {
          try {
            await document.documentElement.requestFullscreen();
            state.hasEnteredFullscreen = true;
            hideOverlay(el.gateOverlay);
            setWorkspaceLocked(false);
            sendTelemetryEvent('fullscreen_entered', { fullscreen_supported: true });
          } catch (err) {
            sendTelemetryEvent('fullscreen_denied', { reason: err?.message || 'permission_denied' });
            handleUnsupportedFullscreen('Fullscreen permission was denied or blocked by browser settings. Retry above or continue with telemetry logged.');
          }
        });
      }

      if (el.gateFallbackBtn) {
        el.gateFallbackBtn.addEventListener('click', function () {
          state.fullscreenFallbackAccepted = true;
          hideOverlay(el.gateOverlay);
          setWorkspaceLocked(false);
          sendTelemetryEvent('fullscreen_unsupported', { reason: 'user_fallback_after_denial' });
        });
      }

      if (el.returnFullscreenBtn) {
        el.returnFullscreenBtn.addEventListener('click', async function () {
          try {
            await document.documentElement.requestFullscreen();
            state.interruptionActive = false;
            clearInterval(state.interruptCountdownTimer);
            hideOverlay(el.interruptOverlay);
            setWorkspaceLocked(false);
            sendTelemetryEvent('fullscreen_restored', { countdown_seconds: state.countdownSeconds });
          } catch (err) {
            sendTelemetryEvent('fullscreen_denied', { reason: 'restore_denied' });
            if (el.interruptError) {
              el.interruptError.textContent = 'Fullscreen could not be restored automatically. Please allow fullscreen in your browser and click Return to Fullscreen again.';
              el.interruptError.classList.remove('d-none');
            }
          }
        });
      }

      document.addEventListener('fullscreenchange', function () {
        if (state.submitted || state.fullscreenFallbackAccepted) return;
        const isFullscreen = Boolean(document.fullscreenElement);

        if (isFullscreen) {
          state.hasEnteredFullscreen = true;
          hideOverlay(el.gateOverlay);
          if (state.interruptionActive) {
            state.interruptionActive = false;
            clearInterval(state.interruptCountdownTimer);
            hideOverlay(el.interruptOverlay);
            sendTelemetryEvent('fullscreen_restored', {});
          }
          setWorkspaceLocked(false);
        } else if (state.hasEnteredFullscreen && !state.interruptionActive) {
          sendTelemetryEvent('fullscreen_exited', { countdown_seconds: state.countdownSeconds });
          startInterruptionOverlay();
        }
      });

      document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
          sendTelemetryEvent('visibility_hidden', { visibility_state: 'hidden' });
        } else {
          sendTelemetryEvent('visibility_visible', { visibility_state: 'visible' });
        }
      });

      window.addEventListener('blur', function () {
        sendTelemetryEvent('window_blur', {});
      });

      window.addEventListener('focus', function () {
        sendTelemetryEvent('window_focus', {});
      });

      // Scoped exam-page restrictions (preserve normal written answer typing and assistive accessibility).
      if (state.restrictContextMenu) {
        document.addEventListener('contextmenu', function (e) {
          if (el.examShell && el.examShell.contains(e.target)) {
            e.preventDefault();
            sendTelemetryEvent('context_menu_blocked', { surface: 'exam_shell' });
          }
        });
      }

      if (state.restrictCopyPaste) {
        ['copy', 'cut'].forEach((evtName) => {
          document.addEventListener(evtName, function (e) {
            if (e.target && e.target.tagName === 'TEXTAREA') {
              return;
            }
            if (el.examShell && el.examShell.contains(e.target)) {
              e.preventDefault();
              sendTelemetryEvent('copy_blocked', { surface: evtName });
            }
          });
        });

        document.addEventListener('paste', function (e) {
          if (el.examShell && el.examShell.contains(e.target)) {
            e.preventDefault();
            sendTelemetryEvent('paste_blocked', { surface: e.target.tagName || 'exam_shell' });
          }
        });
      }

      document.addEventListener('keydown', function (e) {
        const key = (e.key || '').toLowerCase();
        const mod = e.ctrlKey || e.metaKey;
        const inTextarea = e.target && e.target.tagName === 'TEXTAREA';

        let blockedShortcut = null;
        if (key === 'f12') {
          blockedShortcut = 'F12';
        } else if (key === 'printscreen') {
          blockedShortcut = 'PrintScreen';
        } else if (mod && e.shiftKey && ['i', 'j', 'c'].includes(key)) {
          blockedShortcut = 'Mod+Shift+' + key.toUpperCase();
        } else if (mod && key === 'u') {
          blockedShortcut = 'Mod+U';
        } else if (state.restrictCopyPaste && mod && key === 'v') {
          blockedShortcut = 'Mod+V';
        } else if (state.restrictCopyPaste && !inTextarea && mod && (key === 'c' || key === 'x')) {
          blockedShortcut = 'Mod+' + key.toUpperCase();
        }

        if (blockedShortcut) {
          e.preventDefault();
          sendTelemetryEvent('prohibited_shortcut', { shortcut: blockedShortcut });
        }
      });
    }

    // Hydrate any locally queued offline edits into memory on reconnection/reload.
    function loadOfflineQueue() {
      try {
        const raw = window.sessionStorage.getItem(state.queueKey);
        return raw ? JSON.parse(raw) : {};
      } catch (e) {
        return {};
      }
    }

    function persistOfflineQueue(queue) {
      try {
        if (Object.keys(queue).length === 0) {
          window.sessionStorage.removeItem(state.queueKey);
        } else {
          window.sessionStorage.setItem(state.queueKey, JSON.stringify(queue));
        }
      } catch (e) {
        // Ignore storage quota issues.
      }
    }

    function applyQueuedOfflineAnswers() {
      const queued = loadOfflineQueue();
      state.payload.questions.forEach((q) => {
        const item = queued[String(q.attempt_question_id)];
        if (item && item.client_seq > (q.saved_answer.client_seq || 0)) {
          q.saved_answer.selected_option_id = item.selected_option_id ?? null;
          q.saved_answer.selected_option_ids = item.selected_option_ids ?? [];
          q.saved_answer.answer_text = item.answer_text ?? '';
          q.saved_answer.client_seq = item.client_seq;
          q.saved_answer.is_answered = isQuestionAnswered(q);
          state.dirtyMap[q.attempt_question_id] = item;
        }
      });
    }

    function isQuestionAnswered(q) {
      const ans = q.saved_answer;
      if (q.type === 'single_mcq') return Boolean(ans.selected_option_id);
      if (q.type === 'multi_mcq') return Array.isArray(ans.selected_option_ids) && ans.selected_option_ids.length > 0;
      return typeof ans.answer_text === 'string' && ans.answer_text.trim().length > 0;
    }

    function setAutosaveBadge(mode, label) {
      if (!el.autosaveStatus) return;
      const classMap = {
        saved: 'sc-badge sc-badge-success d-none d-md-inline-flex',
        saving: 'sc-badge sc-badge-info d-none d-md-inline-flex',
        unsaved: 'sc-badge sc-badge-warning d-none d-md-inline-flex',
        offline: 'sc-badge sc-badge-danger d-none d-md-inline-flex',
      };
      el.autosaveStatus.className = classMap[mode] || classMap.saved;
      el.autosaveStatus.textContent = label;
    }

    function updateNetworkBadge() {
      const online = navigator.onLine !== false;
      if (el.networkStatus) {
        el.networkStatus.className = online
          ? 'sc-badge sc-badge-info d-none d-lg-inline-flex'
          : 'sc-badge sc-badge-warning d-none d-lg-inline-flex';
        el.networkStatus.textContent = online ? 'Online' : 'Offline';
      }
      if (!online) {
        setAutosaveBadge('offline', 'Offline — Queued');
      }
    }

    function formatTimer(totalSec) {
      const s = Math.max(0, Math.floor(totalSec));
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      const rem = s % 60;
      return [h, m, rem].map((v) => String(v).padStart(2, '0')).join(':');
    }

    function renderGridAndProgress() {
      const total = state.payload.questions.length;
      let answered = 0;

      el.grid.innerHTML = '';
      state.payload.questions.forEach((q, idx) => {
        const isAnswered = isQuestionAnswered(q);
        if (isAnswered) answered++;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sc-qnav-btn sc-tabular-nums';
        if (isAnswered) btn.classList.add('is-answered');
        if (q.is_marked_for_review) btn.classList.add('is-review');
        if (idx === state.currentIndex) btn.classList.add('is-current');
        btn.textContent = String(idx + 1);
        btn.setAttribute('aria-label', `Go to question ${idx + 1}`);

        if (q.is_marked_for_review) {
          const dot = document.createElement('span');
          dot.className = 'sc-qnav-review-dot';
          btn.appendChild(dot);
        }

        btn.addEventListener('click', function () {
          state.currentIndex = idx;
          renderCurrentQuestion();
        });

        el.grid.appendChild(btn);
      });

      el.progressCounter.textContent = `${answered} / ${total}`;
      const pct = total > 0 ? Math.round((answered / total) * 100) : 0;
      el.progressBar.style.width = `${pct}%`;
      el.progressBar.setAttribute('aria-valuenow', String(pct));
    }

    let debounceTimer = null;

    function queueAnswerChange(q) {
      const nextSeq = Number(q.saved_answer.client_seq || 0) + 1;
      q.saved_answer.client_seq = nextSeq;
      q.saved_answer.is_answered = isQuestionAnswered(q);

      const payload = {
        attempt_question_id: q.attempt_question_id,
        selected_option_id: q.saved_answer.selected_option_id || null,
        selected_option_ids: q.saved_answer.selected_option_ids || [],
        answer_text: q.saved_answer.answer_text ?? null,
        is_marked_for_review: Boolean(q.is_marked_for_review),
        client_seq: nextSeq,
      };

      state.dirtyMap[q.attempt_question_id] = payload;
      const offlineQueue = loadOfflineQueue();
      offlineQueue[String(q.attempt_question_id)] = payload;
      persistOfflineQueue(offlineQueue);

      setAutosaveBadge('unsaved', 'Unsaved changes');
      renderGridAndProgress();

      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(flushDirtyQueue, 450);
    }

    function renderCurrentQuestion() {
      const questions = state.payload.questions;
      const q = questions[state.currentIndex];
      if (!q) return;

      el.qIndexLabel.textContent = `Question ${state.currentIndex + 1} of ${questions.length}`;
      el.qTypeBadge.textContent = q.type_label;
      el.qMarksBadge.textContent = `${Number(q.marks).toFixed(2)} Marks`;
      el.qStem.textContent = q.body;

      el.markReviewLabel.textContent = q.is_marked_for_review ? 'Marked for Review' : 'Mark for Review';
      el.markReviewBtn.className = q.is_marked_for_review ? 'btn btn-sm sc-btn-primary' : 'btn btn-sm sc-btn-secondary';

      el.prevBtn.disabled = state.currentIndex === 0;
      el.nextBtn.disabled = state.currentIndex >= questions.length - 1;

      el.responseContainer.innerHTML = '';

      if (q.type === 'single_mcq') {
        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex flex-column gap-2';
        if (state.restrictCopyPaste) wrapper.classList.add('sc-stem-protected');

        q.options.forEach((opt, idx) => {
          const isSelected = Number(q.saved_answer.selected_option_id) === Number(opt.id);
          const label = document.createElement('label');
          label.className = 'sc-option-card' + (isSelected ? ' is-selected' : '');

          const input = document.createElement('input');
          input.type = 'radio';
          input.className = 'form-check-input mt-1 flex-shrink-0';
          input.name = `aq_${q.attempt_question_id}`;
          input.value = String(opt.id);
          input.checked = isSelected;

          input.addEventListener('change', function () {
            q.saved_answer.selected_option_id = Number(opt.id);
            wrapper.querySelectorAll('.sc-option-card').forEach((c) => c.classList.remove('is-selected'));
            label.classList.add('is-selected');
            queueAnswerChange(q);
          });

          const text = document.createElement('span');
          text.style.fontSize = '0.9375rem';
          text.textContent = `${String.fromCharCode(65 + idx)}. ${opt.option_text}`;

          label.appendChild(input);
          label.appendChild(text);
          wrapper.appendChild(label);
        });

        el.responseContainer.appendChild(wrapper);
      } else if (q.type === 'multi_mcq') {
        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex flex-column gap-2';
        if (state.restrictCopyPaste) wrapper.classList.add('sc-stem-protected');

        const currentSet = new Set((q.saved_answer.selected_option_ids || []).map(Number));

        q.options.forEach((opt, idx) => {
          const isSelected = currentSet.has(Number(opt.id));
          const label = document.createElement('label');
          label.className = 'sc-option-card' + (isSelected ? ' is-selected' : '');

          const input = document.createElement('input');
          input.type = 'checkbox';
          input.className = 'form-check-input mt-1 flex-shrink-0';
          input.value = String(opt.id);
          input.checked = isSelected;

          input.addEventListener('change', function () {
            if (input.checked) {
              currentSet.add(Number(opt.id));
              label.classList.add('is-selected');
            } else {
              currentSet.delete(Number(opt.id));
              label.classList.remove('is-selected');
            }
            q.saved_answer.selected_option_ids = Array.from(currentSet).sort((a, b) => a - b);
            queueAnswerChange(q);
          });

          const text = document.createElement('span');
          text.style.fontSize = '0.9375rem';
          text.textContent = `${String.fromCharCode(65 + idx)}. ${opt.option_text}`;

          label.appendChild(input);
          label.appendChild(text);
          wrapper.appendChild(label);
        });

        el.responseContainer.appendChild(wrapper);
      } else {
        const textarea = document.createElement('textarea');
        textarea.className = 'form-control sc-input';
        textarea.rows = q.type === 'long_answer' ? 9 : 4;
        textarea.placeholder = 'Write your response clearly...';
        textarea.value = q.saved_answer.answer_text || '';

        const counter = document.createElement('div');
        counter.className = 'small text-secondary mt-2 sc-tabular-nums';
        const updateCounter = () => {
          const words = textarea.value.trim() ? textarea.value.trim().split(/\s+/).length : 0;
          counter.textContent = `${words} words • ${textarea.value.length} characters`;
        };
        updateCounter();

        textarea.addEventListener('input', function () {
          q.saved_answer.answer_text = textarea.value;
          updateCounter();
          queueAnswerChange(q);
        });

        el.responseContainer.appendChild(textarea);
        el.responseContainer.appendChild(counter);
      }

      renderGridAndProgress();
    }

    async function flushDirtyQueue() {
      if (state.submitted || state.inFlight) return;
      const keys = Object.keys(state.dirtyMap);
      if (keys.length === 0) return;

      if (navigator.onLine === false) {
        setAutosaveBadge('offline', 'Offline — Queued');
        return;
      }

      state.inFlight = true;
      setAutosaveBadge('saving', 'Saving...');

      try {
        for (const key of keys) {
          const item = state.dirtyMap[key];
          if (!item) continue;

          const resp = await fetch(endpoints.saveAnswer, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json',
            },
            body: JSON.stringify(item),
          });

          if (resp.status === 401 || resp.status === 419) {
            setAutosaveBadge('offline', 'Session Expired');
            new bootstrap.Modal(document.getElementById('scSessionExpiredModal')).show();
            state.inFlight = false;
            return;
          }

          const data = await resp.json();

          if (resp.status === 409) {
            if (data.redirect_url) {
              window.location.href = data.redirect_url;
              return;
            }
            setAutosaveBadge('offline', 'Attempt Finalized');
            state.inFlight = false;
            return;
          }

          if (!resp.ok) {
            throw new Error('Autosave failed');
          }

          if (typeof data.remaining_seconds === 'number') {
            state.remainingSeconds = data.remaining_seconds;
            state.lastTickAt = performance.now();
          }

          if (state.dirtyMap[key] && state.dirtyMap[key].client_seq === item.client_seq) {
            delete state.dirtyMap[key];
            const offlineQueue = loadOfflineQueue();
            delete offlineQueue[String(key)];
            persistOfflineQueue(offlineQueue);
          }
        }

        if (Object.keys(state.dirtyMap).length === 0) {
          setAutosaveBadge('saved', 'All changes saved');
        }
      } catch (err) {
        setAutosaveBadge('offline', 'Offline — Retrying');
      } finally {
        state.inFlight = false;
      }
    }

    async function handleMarkReviewClick() {
      const q = state.payload.questions[state.currentIndex];
      if (!q) return;

      q.is_marked_for_review = !q.is_marked_for_review;
      renderCurrentQuestion();

      const reviewUrl = endpoints.toggleReviewTemplate.replace('__AQ__', String(q.attempt_question_id));
      try {
        const resp = await fetch(reviewUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ is_marked_for_review: q.is_marked_for_review }),
        });
        if (resp.status === 409) {
          const data = await resp.json();
          if (data.redirect_url) window.location.href = data.redirect_url;
        }
      } catch (e) {
        // Synced on next full answer save if offline.
      }
    }

    async function autoSubmitOnExpiry() {
      if (state.submitted) return;
      state.submitted = true;

      clearInterval(state.interruptCountdownTimer);
      hideOverlay(el.gateOverlay);
      hideOverlay(el.interruptOverlay);
      new bootstrap.Modal(document.getElementById('scExpiredModal')).show();
      await flushDirtyQueue();

      try {
        const resp = await fetch(endpoints.submit, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ reason: 'timer_expired' }),
        });
        const data = await resp.json();
        if (data.redirect_url) {
          window.sessionStorage.removeItem(state.queueKey);
          window.location.href = data.redirect_url;
          return;
        }
      } catch (e) {
        // Fallback reload
      }
      window.location.reload();
    }

    el.prevBtn.addEventListener('click', function () {
      if (state.currentIndex > 0) {
        state.currentIndex--;
        renderCurrentQuestion();
      }
    });

    el.nextBtn.addEventListener('click', function () {
      if (state.currentIndex < state.payload.questions.length - 1) {
        state.currentIndex++;
        renderCurrentQuestion();
      }
    });

    el.markReviewBtn.addEventListener('click', handleMarkReviewClick);

    el.openSubmitBtn.addEventListener('click', function () {
      let answered = 0;
      let review = 0;
      const total = state.payload.questions.length;
      state.payload.questions.forEach((q) => {
        if (isQuestionAnswered(q)) answered++;
        if (q.is_marked_for_review) review++;
      });

      el.confirmAnswered.textContent = String(answered);
      el.confirmUnanswered.textContent = String(total - answered);
      el.confirmReview.textContent = String(review);

      new bootstrap.Modal(document.getElementById('scSubmitConfirmModal')).show();
    });

    el.finalSubmitForm.addEventListener('submit', async function (e) {
      if (Object.keys(state.dirtyMap).length > 0) {
        e.preventDefault();
        await flushDirtyQueue();
        window.sessionStorage.removeItem(state.queueKey);
        el.finalSubmitForm.submit();
      } else {
        window.sessionStorage.removeItem(state.queueKey);
      }
    });

    window.addEventListener('online', function () {
      updateNetworkBadge();
      flushDirtyQueue();
      sendTelemetryEvent('network_reconnected', {});
    });

    window.addEventListener('offline', function () {
      updateNetworkBadge();
    });

    setInterval(function () {
      const now = performance.now();
      const elapsedSec = Math.floor((now - state.lastTickAt) / 1000);
      if (elapsedSec >= 1) {
        state.remainingSeconds = Math.max(0, state.remainingSeconds - elapsedSec);
        state.lastTickAt += elapsedSec * 1000;
      }

      el.timerDisplay.textContent = formatTimer(state.remainingSeconds);
      if (state.remainingSeconds <= 300) {
        el.timerBox.style.color = '#FCA5A5';
        el.timerBox.style.borderColor = 'rgba(239, 68, 68, 0.45)';
      }

      if (state.remainingSeconds <= 0 && !state.submitted) {
        autoSubmitOnExpiry();
      }
    }, 500);

    setInterval(flushDirtyQueue, 20000);

    applyQueuedOfflineAnswers();
    updateNetworkBadge();
    el.timerDisplay.textContent = formatTimer(state.remainingSeconds);
    renderCurrentQuestion();
    initSecureExamMode();

    if (Object.keys(state.dirtyMap).length > 0) {
      flushDirtyQueue();
    }
  });
})();
