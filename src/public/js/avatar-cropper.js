/* Profile photo cropper: drag to move, pinch / wheel / slider to zoom, rotate in 90° steps.
   Works with mouse, touch and pen (Pointer Events). No dependencies.
   Markup: <dialog data-avatar-cropper data-for="<file input id>"> with
   [data-crop-stage] > canvas, input[data-crop-zoom], and buttons
   [data-crop-rotate] [data-crop-reset] [data-crop-cancel] [data-crop-save]. */
(() => {
  'use strict';

  const dialog = document.querySelector('[data-avatar-cropper]');
  if (!dialog) return;
  const input = document.getElementById(dialog.dataset.for);
  const stage = dialog.querySelector('[data-crop-stage]');
  const canvas = stage.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const zoom = dialog.querySelector('[data-crop-zoom]');
  const preview = document.getElementById('avatarPreview');
  const pending = document.getElementById('avatarPending');
  const OUT = 512;          // saved image is OUT × OUT pixels
  const MAX_ZOOM = 5;       // relative to the "just covers the square" scale

  let img = null, url = null;
  let S = 0;                // stage size in CSS px
  let base = 1;             // scale at which the image just covers the stage
  let z = 1;                // zoom factor (1 … MAX_ZOOM)
  let rot = 0;              // 0, 90, 180, 270
  let x = 0, y = 0;         // image centre offset from stage centre, CSS px
  let applying = false;

  const dims = () => {      // displayed width / height after rotation
    const s = base * z;
    const w = img.naturalWidth * s, h = img.naturalHeight * s;
    return rot % 180 ? [h, w] : [w, h];
  };

  const clamp = () => {
    const [w, h] = dims();
    const mx = Math.max(0, (w - S) / 2), my = Math.max(0, (h - S) / 2);
    x = Math.min(mx, Math.max(-mx, x));
    y = Math.min(my, Math.max(-my, y));
  };

  const paint = (c, size, k) => {   // k = output px per stage px
    c.save();
    c.fillStyle = '#fff';
    c.fillRect(0, 0, size, size);
    c.translate(size / 2 + x * k, size / 2 + y * k);
    c.rotate(rot * Math.PI / 180);
    const s = base * z * k;
    c.scale(s, s);
    c.imageSmoothingQuality = 'high';
    c.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
    c.restore();
  };

  const draw = () => {
    if (!img || !S) return;
    clamp();
    const dpr = window.devicePixelRatio || 1;
    const px = Math.round(S * dpr);
    if (canvas.width !== px) { canvas.width = px; canvas.height = px; }
    paint(ctx, px, dpr);
  };

  const measure = () => {
    const old = S;
    S = stage.clientWidth;
    if (!img || !S) return;
    base = S / Math.min(img.naturalWidth, img.naturalHeight);
    if (old && old !== S) { x *= S / old; y *= S / old; }
    draw();
  };

  const setZoom = (nz, cx = 0, cy = 0) => {   // zoom around a point (stage-centre coords)
    nz = Math.min(MAX_ZOOM, Math.max(1, nz));
    const r = nz / z;
    x = cx - (cx - x) * r;
    y = cy - (cy - y) * r;
    z = nz;
    zoom.value = String(z);
    draw();
  };

  const reset = () => { z = 1; rot = 0; x = 0; y = 0; zoom.value = '1'; draw(); };

  /* --- Pointer gestures ------------------------------------------------- */
  const pts = new Map();
  let last = null;          // previous gesture snapshot

  const snapshot = () => {
    const r = stage.getBoundingClientRect();
    const list = [...pts.values()].map(p => [p.x - r.left - r.width / 2, p.y - r.top - r.height / 2]);
    const cx = list.reduce((a, p) => a + p[0], 0) / list.length;
    const cy = list.reduce((a, p) => a + p[1], 0) / list.length;
    const d = list.length > 1 ? Math.hypot(list[0][0] - list[1][0], list[0][1] - list[1][1]) : 0;
    return { cx, cy, d, n: list.length };
  };

  stage.addEventListener('pointerdown', (e) => {
    try { stage.setPointerCapture(e.pointerId); } catch (_) { /* synthetic pointer */ }
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    last = snapshot();
    stage.classList.add('is-dragging');
  });

  stage.addEventListener('pointermove', (e) => {
    if (!pts.has(e.pointerId) || !img) return;
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    const now = snapshot();
    if (last && now.n === last.n) {
      x += now.cx - last.cx;
      y += now.cy - last.cy;
      if (now.n > 1 && last.d > 0) setZoom(z * now.d / last.d, now.cx, now.cy);
      else draw();
    }
    last = now;
  });

  const lift = (e) => {
    pts.delete(e.pointerId);
    last = pts.size ? snapshot() : null;
    if (!pts.size) stage.classList.remove('is-dragging');
  };
  stage.addEventListener('pointerup', lift);
  stage.addEventListener('pointercancel', lift);

  stage.addEventListener('wheel', (e) => {
    e.preventDefault();
    const r = stage.getBoundingClientRect();
    setZoom(z * Math.exp(-e.deltaY * 0.0015), e.clientX - r.left - r.width / 2, e.clientY - r.top - r.height / 2);
  }, { passive: false });

  // Keyboard: arrows move, +/- zoom, R rotates.
  stage.addEventListener('keydown', (e) => {
    const step = e.shiftKey ? 20 : 5;
    const k = { ArrowLeft: [step, 0], ArrowRight: [-step, 0], ArrowUp: [0, step], ArrowDown: [0, -step] }[e.key];
    if (k) { x += k[0]; y += k[1]; draw(); e.preventDefault(); }
    else if (e.key === '+' || e.key === '=') setZoom(z * 1.1);
    else if (e.key === '-') setZoom(z / 1.1);
    else if (e.key === 'r' || e.key === 'R') rotate();
  });

  /* --- Controls ---------------------------------------------------------- */
  const rotate = () => { rot = (rot + 90) % 360; [x, y] = [-y, x]; draw(); };

  zoom.addEventListener('input', () => setZoom(parseFloat(zoom.value)));
  dialog.querySelector('[data-crop-rotate]').addEventListener('click', rotate);
  dialog.querySelector('[data-crop-reset]').addEventListener('click', reset);
  dialog.querySelector('[data-crop-cancel]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => {
    if (!applying) input.value = '';
    if (url) { URL.revokeObjectURL(url); url = null; }
  });
  window.addEventListener('resize', () => { if (dialog.open) measure(); });

  dialog.querySelector('[data-crop-save]').addEventListener('click', () => {
    const out = document.createElement('canvas');
    out.width = OUT; out.height = OUT;
    paint(out.getContext('2d'), OUT, OUT / S);
    out.toBlob((blob) => {
      if (!blob) return;
      applying = true;
      const file = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
      const shown = document.createElement('img');
      shown.alt = '';
      shown.src = URL.createObjectURL(blob);
      preview?.replaceChildren(shown);
      if (pending) pending.hidden = false;
      dialog.close();

      try {   // put the cropped file back into the form's input and submit normally
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
      } catch (_) { // very old browsers: send it ourselves
        const fd = new FormData(input.form);
        fd.set('avatar', file);
        fetch(input.form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(() => window.location.reload());
      }
    }, 'image/jpeg', 0.92);
  });

  /* --- Open on file choice ------------------------------------------------ */
  input.addEventListener('change', () => {
    if (applying) return;
    const file = input.files && input.files[0];
    if (!file) return;
    url = URL.createObjectURL(file);
    const next = new Image();
    next.onload = () => {
      img = next;
      if (!dialog.open) dialog.showModal();
      reset();
      requestAnimationFrame(measure);
      stage.focus({ preventScroll: true });
    };
    next.onerror = () => {
      input.value = '';
      alert(dialog.dataset.errorText || 'Could not read this image.');
    };
    next.src = url;
  });
})();
