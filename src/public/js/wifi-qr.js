/*
 * Wi-Fi QR codes on router cards. A guest scans the code with the phone
 * camera and joins the network without typing the password.
 * Format: WIFI:T:WPA;S:<ssid>;P:<password>;;  (special characters escaped)
 * Needs public/js/vendor/qrcode.js (qrcode-generator, MIT).
 */
(() => {
  'use strict';
  if (typeof qrcode === 'undefined') return;

  // SSIDs and passwords may contain Arabic or other non-ASCII text.
  qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];

  const esc = (value) => String(value).replace(/([\\;,:"])/g, '\\$1');

  const wifiString = (ssid, password) => password
    ? `WIFI:T:WPA;S:${esc(ssid)};P:${esc(password)};;`
    : `WIFI:T:nopass;S:${esc(ssid)};;`;

  const svgFor = (text) => {
    const qr = qrcode(0, 'M');
    qr.addData(text, 'Byte');
    qr.make();
    return qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
  };

  // Full-screen view, so a guest can scan it from the front-desk screen.
  let overlay = null;
  const showLarge = (svg, ssid) => {
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.className = 'qr-overlay';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');
      overlay.innerHTML = '<div class="qr-overlay__box"><div class="qr-overlay__code"></div><bdi class="qr-overlay__name" dir="ltr"></bdi></div>';
      overlay.addEventListener('click', () => overlay.classList.remove('is-open'));
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape') overlay.classList.remove('is-open'); });
      document.body.appendChild(overlay);
    }
    overlay.querySelector('.qr-overlay__code').innerHTML = svg;
    overlay.querySelector('.qr-overlay__name').textContent = ssid;
    overlay.classList.add('is-open');
  };

  document.querySelectorAll('[data-wifi-qr]').forEach((box) => {
    const ssid = box.dataset.ssid || '';
    if (!ssid) return;
    try {
      const svg = svgFor(wifiString(ssid, box.dataset.password || ''));
      const target = box.querySelector('.router__qr-code') || box;
      target.innerHTML = svg;
      box.hidden = false;
      box.addEventListener('click', () => showLarge(svg, ssid));
      box.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); showLarge(svg, ssid); }
      });
    } catch (err) {
      box.hidden = true; // too long for a QR code; the text is still on the card
    }
  });
})();
