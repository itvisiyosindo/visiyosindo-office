<script type="importmap">
{
  "imports": {
    "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
    "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
  }
}
</script>
<style>
  .ai-avatar-launcher {
    position: fixed; bottom: 84px; right: 20px; left: auto;
    cursor: grab; z-index: 1035; user-select: none; touch-action: none;
    transition: opacity 0.2s ease, transform 0.2s ease;
  }
  .ai-avatar-launcher.dragging { cursor: grabbing; }
  .ai-avatar-launcher.vision-hidden,
  .ai-avatar-launcher.vision-chat-hidden { display: none !important; }
  .vision-3d-canvas {
    position: relative; width: 112px; height: 112px;
  }
  .vision-hide-btn {
    position: absolute; top: 2px; right: 2px; z-index: 5;
    width: 24px; height: 24px; border-radius: 50%;
    border: 1px solid #cbd5e1; background: rgba(255, 255, 255, 0.92);
    color: #475569; font-size: 11px; line-height: 1;
    display: inline-flex; align-items: center; justify-content: center;
    cursor: pointer; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
    opacity: 0.72; transition: opacity 0.15s ease, background 0.15s ease, color 0.15s ease;
  }
  .ai-avatar-launcher:hover .vision-hide-btn,
  .vision-hide-btn:focus { opacity: 1; }
  .vision-hide-btn:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
  .vision-minimized-pill {
    position: fixed; bottom: 88px; right: 0; z-index: 1035;
    display: none; align-items: center; gap: 6px;
    padding: 7px 11px 7px 12px; border: 1px solid rgba(255, 255, 255, 0.25);
    border-right: none; border-radius: 999px 0 0 999px;
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
    color: #fff; font-size: 11.5px; font-weight: 700; letter-spacing: 0.2px;
    cursor: pointer; box-shadow: -4px 6px 18px rgba(30, 58, 138, 0.28);
    transition: transform 0.15s ease, padding-right 0.15s ease;
  }
  .vision-minimized-pill:hover { padding-right: 15px; }
  .vision-minimized-pill.show { display: inline-flex; }
  .vision-minimized-pill.vision-chat-hidden { display: none !important; }
  .vision-lunch-bubble {
    display: none; position: absolute; bottom: 105%; right: 0; left: auto; width: 220px;
    background: #ffffff; color: #0f172a; font-size: 11.5px; line-height: 1.4;
    padding: 8px 11px; border-radius: 12px;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.18); border: 1px solid #cbd5e1; z-index: 1037;
  }
  .ai-chat-panel {
    position: fixed; bottom: 90px; right: 92px; width: 340px; max-width: calc(100vw - 24px);
    height: 430px; max-height: calc(100dvh - 100px); background: #ffffff; border-radius: 16px;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.22); border: 1px solid #e2e8f0;
    display: none; flex-direction: column; overflow: hidden; z-index: 1036;
  }
  .ai-chat-panel.open { display: flex; }
  .ai-chat-header {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
    color: #fff; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center;
  }
  .ai-chat-messages {
    flex: 1; padding: 10px; overflow-y: auto; background: #f8fafc;
    display: flex; flex-direction: column; gap: 8px;
  }
  .ai-msg { max-width: 86%; padding: 8px 11px; border-radius: 12px; font-size: 12px; line-height: 1.45; }
  .ai-msg.bot { align-self: flex-start; background: #fff; border: 1px solid #e2e8f0; color: #0f172a; }
  .ai-msg.user { align-self: flex-end; background: #2563eb; color: #fff; }
  .ai-quick-actions {
    padding: 6px 10px; background: #fff; border-top: 1px solid #e2e8f0;
    display: flex; gap: 5px; flex-wrap: wrap;
  }
  .ai-quick-chip {
    background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 12px;
    padding: 3px 8px; font-size: 10.5px; font-weight: 600; color: #334155; cursor: pointer;
  }
  .ai-quick-chip:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
  .ai-chat-input-wrap { padding: 8px 10px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; gap: 6px; }
  .ai-chat-input {
    flex: 1; border: 1px solid #cbd5e1; border-radius: 18px; padding: 6px 12px; font-size: 12px; outline: none;
  }
  .ai-send-btn {
    width: 32px; height: 32px; border-radius: 50%; border: none; background: #2563eb; color: #fff; cursor: pointer;
  }
  /* Sembunyikan total di mode standalone Internal Chat */
  body.icw-standalone-app #visionLauncher,
  body.icw-standalone-app #visionMinimizedPill,
  body.icw-standalone-app #vymAiChatPanel {
    display: none !important;
  }
  @media (max-width: 768px) {
    .ai-avatar-launcher { bottom: 78px; right: 12px; }
    .vision-3d-canvas { width: 76px; height: 76px; }
    .vision-hide-btn { opacity: 0.95; width: 22px; height: 22px; font-size: 10px; top: -2px; right: -2px; }
    .vision-minimized-pill { bottom: 82px; padding: 6px 9px 6px 10px; font-size: 11px; }
  }
</style>

<div class="ai-avatar-launcher" id="visionLauncher" title="VISION — Asisten Kerja Cerdas VYM (geser untuk pindah posisi)">
  <button type="button" class="vision-hide-btn" id="visionHideBtn" title="Sembunyikan VISION" aria-label="Sembunyikan VISION">
    <i class="fas fa-times"></i>
  </button>
  <div id="visionLunchBubble" class="vision-lunch-bubble">
    <div style="font-weight:700; color:#1e3a8a; margin-bottom:2px;">🍱 Waktunya Makan Siang!</div>
    Jangan lupa makan siang ya <strong><?= htmlspecialchars(sessNama()) ?></strong>, supaya tetap semangat kerja sampai pulang! 💪
  </div>
  <div id="vision3dCanvas" class="vision-3d-canvas"></div>
</div>

<button type="button" class="vision-minimized-pill" id="visionMinimizedPill" title="Tampilkan kembali VISION">
  <i class="fas fa-robot"></i>
  <span>VISION</span>
</button>

<div class="ai-chat-panel" id="vymAiChatPanel">
  <div class="ai-chat-header">
    <div style="display:flex; align-items:center; gap:9px;">
      <img id="visionHeaderPortrait" src="" alt="VISION" style="width:34px; height:34px; border-radius:50%; border:1.5px solid rgba(255,255,255,0.7); background:rgba(255,255,255,0.15); object-fit:cover;">
      <div>
        <div style="font-size:13px; font-weight:700;">VISION</div>
        <div style="font-size:10px; opacity:0.85;">Asisten Kerja Cerdas VYM</div>
      </div>
    </div>
    <button type="button" onclick="toggleVymAiChat()" style="background:none;border:none;color:#fff;font-size:15px;cursor:pointer;"><i class="fas fa-times"></i></button>
  </div>
  <div style="background:#fffbeb; color:#92400e; font-size:10.5px; padding:5px 10px; border-bottom:1px solid #fde68a; text-align:center; font-weight:600;">
    <i class="fas fa-tools"></i> Note: VISION masih dalam pengembangan oleh tim IT
  </div>
  <div class="ai-chat-messages" id="vymAiMessages">
    <div class="ai-msg bot">Hai <strong><?= htmlspecialchars(sessNama()) ?></strong>! 👋 Aku <strong>VISION</strong>. Ada yang bisa aku bantu hari ini?</div>
  </div>
  <div class="ai-quick-actions">
    <button type="button" class="ai-quick-chip" onclick="vymAiQuick('Sisa cuti saya?')">Sisa cuti?</button>
    <button type="button" class="ai-quick-chip" onclick="vymAiQuick('Status CAPA saya?')">Status CAPA?</button>
    <button type="button" class="ai-quick-chip" onclick="vymAiQuick('Cara ajukan izin?')">Cara izin?</button>
    <button type="button" class="ai-quick-chip" onclick="vymAiQuick('Absen luar radius?')">Luar radius?</button>
  </div>
  <div class="ai-chat-input-wrap">
    <input type="text" class="ai-chat-input" id="vymAiInput" placeholder="Ketik pertanyaan..." onkeypress="if(event.key==='Enter') vymAiSend()">
    <button type="button" class="ai-send-btn" onclick="vymAiSend()"><i class="fas fa-paper-plane"></i></button>
  </div>
</div>

<script type="module">
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const container = document.getElementById('vision3dCanvas');
if (container) {
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(40, 1, 0.1, 100);
  const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, preserveDrawingBuffer: true });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.domElement.style.width = '100%';
  renderer.domElement.style.height = '100%';
  renderer.domElement.style.display = 'block';
  container.appendChild(renderer.domElement);

  function syncCanvasSize() {
    const fallback = window.innerWidth <= 768 ? 76 : 112;
    const w = container.clientWidth || fallback;
    const h = container.clientHeight || w;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
  }
  syncCanvasSize();
  window.syncVisionCanvasSize = syncCanvasSize;
  window.addEventListener('resize', syncCanvasSize);

  scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.8));
  const dir = new THREE.DirectionalLight(0xffffff, 2.0);
  dir.position.set(3, 5, 4);
  scene.add(dir);

  // ===== Animasi interaktif VISION =====
  const root = new THREE.Group();
  scene.add(root);
  const part = {}, mata = {};
  const clock = new THREE.Clock();
  const AKSI = { lambai: 2.4, lompat: 1.2, putar: 1.4, angguk: 1.2, tengok: 2.6, kaget: 0.9 }; // durasi (detik)
  let t = 0, aksi = null, mulai = 0, berikutKedip = 2, berikutIseng = 9, hover = false, berpikir = false, hadiah = false;
  let gerakTerakhir = 0, giliran = 0;
  let badan = null, kado = null, kHadiah = 0; // kHadiah: 0 = pose biasa, 1 = menyodorkan kado
  const lihat = { x: 0, y: 0 };

  function main(nama) {
    if (!AKSI[nama]) return;
    aksi = nama; mulai = t; berikutIseng = t + 9 + Math.random() * 6;
  }
  // Diklik: bergantian melambai, berputar, melompat
  window.playVisionAnim = function (nama) {
    gerakTerakhir = t;
    main(nama || ['lambai', 'putar', 'lompat'][giliran++ % 3]);
  };
  window.setVisionBerpikir = function (v) { berpikir = !!v; gerakTerakhir = t; if (!v) main('angguk'); };
  // Pose menyodorkan kado (dipakai pesan akhir tahun)
  window.setVisionHadiah = function (v) { hadiah = !!v; gerakTerakhir = t; };

  function buatKado() {
    const g = new THREE.Group();
    const merah = new THREE.MeshStandardMaterial({ color: 0xe11d48, roughness: 0.55 });
    const emas = new THREE.MeshStandardMaterial({ color: 0xfbbf24, roughness: 0.35 });
    const kotak = (w, h, d, bahan, y) => {
      const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), bahan);
      m.position.y = y;
      g.add(m);
    };
    kotak(0.6, 0.46, 0.6, merah, 0);
    kotak(0.68, 0.13, 0.68, merah, 0.28);
    kotak(0.13, 0.6, 0.7, emas, 0.055);
    kotak(0.7, 0.6, 0.13, emas, 0.055);
    [-1, 1].forEach((s) => {
      const pita = new THREE.Mesh(new THREE.TorusGeometry(0.1, 0.035, 10, 24), emas);
      pita.position.set(s * 0.11, 0.43, 0);
      pita.rotation.z = s * -0.5;
      pita.scale.x = 1.3;
      g.add(pita);
    });
    g.position.set(0, 0.9, 1.0);
    return g;
  }

  window.addEventListener('pointermove', (e) => {
    const r = container.getBoundingClientRect();
    if (!r.width) return;
    if (t - gerakTerakhir > 45) main('kaget'); // terbangun
    gerakTerakhir = t;
    lihat.x = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / 420));
    lihat.y = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / 420));
  });
  container.addEventListener('pointerenter', () => { hover = true; });
  container.addEventListener('pointerleave', () => { hover = false; });

  new GLTFLoader().load('<?= base_url("assets/img/VYRA.glb") ?>?v=7', (gltf) => {
    const model = gltf.scene;
    const box = new THREE.Box3().setFromObject(model);
    const size = box.getSize(new THREE.Vector3()).length();
    model.position.sub(box.getCenter(new THREE.Vector3()));
    root.add(model);
    badan = model;
    ['kepala_grup', 'mata_kedip', 'bahu_kanan', 'bahu_kiri', 'cincin_hover', 'titik0', 'titik1', 'titik2'].forEach((n) => {
      const o = model.getObjectByName(n);
      if (o) part[n] = { o: o, x: o.position.x, y: o.position.y, z: o.position.z };
    });
    ['normal', 'senang', 'hati', 'kedip', 'pikir', 'kaget', 'tidur'].forEach((n) => {
      const o = model.getObjectByName('eks_' + n);
      if (o) mata[n] = o;
    });
    ekspresi('senang');
    camera.position.set(0, 0.2, size * 1.38);
    camera.lookAt(0, 0, 0);
    renderer.render(scene, camera);
    const portraitImg = document.getElementById('visionHeaderPortrait');
    if (portraitImg) portraitImg.src = renderer.domElement.toDataURL('image/png');
    main('lambai'); // sapaan saat halaman dibuka
  });

  // 0 -> 1 -> 0 dengan awal dan akhir yang halus
  const halus = (p, tepi) => { const k = Math.max(0, Math.min(1, p / tepi, (1 - p) / tepi)); return k * k * (3 - 2 * k); };
  const RAD = Math.PI / 180;
  const ekspresi = (nama) => { for (const n in mata) mata[n].visible = (n === nama); };

  // Gerakkan lengan sirip (derajat): bahu = buka ke samping, maju = ayun ke depan
  function lengan(nama, p) {
    const bahu = part['bahu_' + nama];
    if (bahu) bahu.o.rotation.set(-p.maju * RAD, 0, p.bahu * RAD);
  }

  function update(delta) {
    t += delta;
    let p = 0;
    if (aksi) { p = (t - mulai) / AKSI[aksi]; if (p >= 1) { aksi = null; p = 0; } }
    const tidur = !aksi && !berpikir && !hadiah && !hover && t - gerakTerakhir > 45;
    if (!aksi && !berpikir && !hadiah && !tidur && t > berikutIseng) main(Math.random() < 0.5 ? 'tengok' : 'lambai');

    // idle: mengambang dan bernapas
    let y = Math.sin(t * 2.2) * 0.045, miring = Math.sin(t * 1.1) * 0.02, putar = lihat.x * 0.18;
    let hx = lihat.y * 0.16, hy = lihat.x * 0.28, hz = Math.sin(t * 0.9) * 0.03;
    const ayun = Math.sin(t * 2.2 - 0.9) * 2.5;
    // Nilai negatif = lengan kanan membuka ke luar; lengan kiri kebalikannya.
    const ka = { bahu: -ayun, maju: 0 }, ki = { bahu: ayun, maju: 0 };
    let wajah = 'normal';

    if (aksi === 'lambai') {
      const k = halus(p, 0.2), g = Math.sin(p * Math.PI * 8);
      ka.bahu += (-80 + g * 20) * k;
      hz += 0.12 * k; wajah = 'senang';
    } else if (aksi === 'lompat') {
      const k = halus(p, 0.3);
      y += Math.abs(Math.sin(p * Math.PI * 2)) * 0.2 * (1 - p * 0.5);
      ka.bahu += -75 * k; ki.bahu += 75 * k;
      wajah = 'hati';
    } else if (aksi === 'putar') {
      putar += p * p * (3 - 2 * p) * Math.PI * 2;
      const k = halus(p, 0.3);
      ka.bahu += -55 * k; ki.bahu += 55 * k;
      wajah = 'senang';
    } else if (aksi === 'angguk') {
      hx += Math.sin(p * Math.PI * 4) * 0.2 * halus(p, 0.2);
      wajah = 'kedip';
    } else if (aksi === 'tengok') {
      hy += Math.sin(p * Math.PI * 2) * 0.55;
    } else if (aksi === 'kaget') {
      y += Math.sin(p * Math.PI) * 0.15;
      wajah = 'kaget';
    } else if (hover) {
      hz += Math.sin(t * 5) * 0.05;
      wajah = 'senang';
    }
    if (berpikir) {
      hz += 0.18; hx -= 0.1;
      ka.bahu = 25; ka.maju = 120;
      wajah = 'pikir';
    }
    kHadiah = hadiah ? Math.min(1, kHadiah + delta * 2.5) : Math.max(0, kHadiah - delta * 4);
    if (kHadiah > 0) {
      const k = kHadiah * kHadiah * (3 - 2 * kHadiah), sodor = Math.sin(t * 3);
      ka.bahu += (55 - ka.bahu) * k; ka.maju += (60 + sodor * 4 - ka.maju) * k;
      ki.bahu += (-55 - ki.bahu) * k; ki.maju += (60 + sodor * 4 - ki.maju) * k;
      if (wajah === 'normal') wajah = 'senang';
      if (!kado && badan) { kado = buatKado(); badan.add(kado); }
      if (kado) {
        kado.scale.setScalar(Math.max(0.001, k));
        kado.position.z = 1.0 + sodor * 0.05;
      }
    }
    if (kado) kado.visible = kHadiah > 0;
    if (tidur) { hx += 0.22; hz += 0.14; y = Math.sin(t * 1.1) * 0.03; wajah = 'tidur'; }

    root.position.y = y;
    root.rotation.z = miring;
    root.rotation.y = putar;
    if (part.kepala_grup) part.kepala_grup.o.rotation.set(hx, hy, hz);
    lengan('kanan', ka);
    lengan('kiri', ki);

    // cincin cahaya di bawah kaki berdenyut
    if (part.cincin_hover) {
      const d = 1 + Math.sin(t * 3) * 0.07;
      part.cincin_hover.o.scale.set(d, 1, d);
      part.cincin_hover.o.position.y = part.cincin_hover.y - y;
    }

    // mata: ekspresi, berkedip, mengikuti kursor
    ekspresi(wajah);
    for (let i = 0; i < 3; i++) {
      const d = part['titik' + i];
      if (d) d.o.position.y = d.y + Math.max(0, Math.sin(t * 7 - i * 0.9)) * 0.1;
    }
    const m = part.mata_kedip;
    if (m) {
      const d = t - berikutKedip;
      m.o.scale.y = wajah === 'normal' && d > 0 && d < 0.18 ? Math.max(0.1, Math.abs(d - 0.09) / 0.09) : 1;
      if (d >= 0.18) berikutKedip = t + 2 + Math.random() * 3.5;
      m.o.position.x = m.x + lihat.x * 0.06;
      m.o.position.y = m.y - lihat.y * 0.04;
    }
  }

  function animate() {
    requestAnimationFrame(animate);
    update(Math.min(clock.getDelta(), 0.05));
    renderer.render(scene, camera);
  }
  animate();
}
</script>

<script>
(function() {
  var POS_KEY = 'vym_vision_pos_v1';
  var HIDE_KEY = 'vym_vision_hidden_v1';
  var launcher = document.getElementById('visionLauncher');
  var hideBtn = document.getElementById('visionHideBtn');
  var pill = document.getElementById('visionMinimizedPill');
  var panel = document.getElementById('vymAiChatPanel');
  var lunchBubble = document.getElementById('visionLunchBubble');
  if (!launcher) return;

  function getLauncherSize() {
    var r = launcher.getBoundingClientRect();
    var fallback = window.innerWidth <= 768 ? 76 : 112;
    return { w: r.width || fallback, h: r.height || fallback };
  }

  function clampPosition(left, top) {
    var sz = getLauncherSize();
    var maxLeft = Math.max(8, window.innerWidth - sz.w - 8);
    var maxTop = Math.max(8, window.innerHeight - sz.h - 8);
    return {
      left: Math.max(8, Math.min(maxLeft, left)),
      top: Math.max(8, Math.min(maxTop, top))
    };
  }

  function syncBubbleAlignment() {
    if (!lunchBubble) return;
    var r = launcher.getBoundingClientRect();
    if (r.left < window.innerWidth / 2) {
      lunchBubble.style.left = '0';
      lunchBubble.style.right = 'auto';
    } else {
      lunchBubble.style.right = '0';
      lunchBubble.style.left = 'auto';
    }
  }

  function applySavedPosition() {
    try {
      var raw = localStorage.getItem(POS_KEY);
      if (!raw) return;
      var saved = JSON.parse(raw);
      if (typeof saved.left === 'number' && typeof saved.top === 'number') {
        var c = clampPosition(saved.left, saved.top);
        launcher.style.left = c.left + 'px';
        launcher.style.top = c.top + 'px';
        launcher.style.right = 'auto';
        launcher.style.bottom = 'auto';
        syncBubbleAlignment();
      }
    } catch (e) {}
  }

  function setVisionHidden(hidden) {
    if (hidden) {
      launcher.classList.add('vision-hidden');
      if (pill) pill.classList.add('show');
      if (panel) panel.classList.remove('open');
    } else {
      launcher.classList.remove('vision-hidden');
      if (pill) pill.classList.remove('show');
      applySavedPosition();
      if (typeof window.syncVisionCanvasSize === 'function') {
        setTimeout(window.syncVisionCanvasSize, 20);
      }
    }
    try { localStorage.setItem(HIDE_KEY, hidden ? '1' : '0'); } catch (e) {}
  }

  // Restore hidden state & position on load
  var isInitiallyHidden = false;
  try { isInitiallyHidden = localStorage.getItem(HIDE_KEY) === '1'; } catch (e) {}
  if (isInitiallyHidden) {
    setVisionHidden(true);
  } else {
    applySavedPosition();
  }

  if (hideBtn) {
    hideBtn.addEventListener('pointerdown', function(e) { e.stopPropagation(); });
    hideBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      setVisionHidden(true);
    });
  }

  if (pill) {
    pill.addEventListener('click', function() {
      setVisionHidden(false);
    });
  }

  // Unified mouse + touch drag via Pointer Events
  var isDragging = false, hasMoved = false, activePointerId = null;
  var startX = 0, startY = 0, origLeft = 0, origTop = 0;

  launcher.addEventListener('pointerdown', function(e) {
    if (e.target.closest('#visionHideBtn') || e.target.closest('#visionLunchBubble')) return;
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    isDragging = true;
    hasMoved = false;
    activePointerId = e.pointerId;
    launcher.classList.add('dragging');
    var rect = launcher.getBoundingClientRect();
    startX = e.clientX;
    startY = e.clientY;
    origLeft = rect.left;
    origTop = rect.top;
    if (launcher.setPointerCapture) {
      try { launcher.setPointerCapture(e.pointerId); } catch (err) {}
    }
  });

  window.addEventListener('pointermove', function(e) {
    if (!isDragging || e.pointerId !== activePointerId) return;
    var dx = e.clientX - startX;
    var dy = e.clientY - startY;
    if (Math.abs(dx) > 5 || Math.abs(dy) > 5) hasMoved = true;
    if (!hasMoved) return;
    var c = clampPosition(origLeft + dx, origTop + dy);
    launcher.style.left = c.left + 'px';
    launcher.style.top = c.top + 'px';
    launcher.style.right = 'auto';
    launcher.style.bottom = 'auto';
  });

  function finishDrag(e) {
    if (!isDragging || e.pointerId !== activePointerId) return;
    isDragging = false;
    activePointerId = null;
    launcher.classList.remove('dragging');
    if (hasMoved) {
      var rect = launcher.getBoundingClientRect();
      try {
        localStorage.setItem(POS_KEY, JSON.stringify({ left: Math.round(rect.left), top: Math.round(rect.top) }));
      } catch (err) {}
      syncBubbleAlignment();
    } else {
      if (typeof window.playVisionAnim === 'function') window.playVisionAnim();
      toggleVymAiChat();
    }
  }

  window.addEventListener('pointerup', finishDrag);
  window.addEventListener('pointercancel', finishDrag);

  window.addEventListener('resize', function() {
    if (launcher.style.left && launcher.style.top && !launcher.classList.contains('vision-hidden')) {
      var rect = launcher.getBoundingClientRect();
      var c = clampPosition(rect.left, rect.top);
      launcher.style.left = c.left + 'px';
      launcher.style.top = c.top + 'px';
      syncBubbleAlignment();
    }
  });

  // Otomatis sembunyikan VISION saat Internal Chat dibuka (khususnya di HP/fullscreen)
  function syncWithInternalChat() {
    var icwPanel = document.getElementById('icw-panel');
    var icwRoot = document.getElementById('icw-root');
    var chatOpen = !!(
      document.body.classList.contains('icw-standalone-app') ||
      (icwPanel && icwPanel.classList.contains('open')) ||
      (icwRoot && icwRoot.classList.contains('icw-fullscreen'))
    );
    launcher.classList.toggle('vision-chat-hidden', chatOpen);
    if (pill) pill.classList.toggle('vision-chat-hidden', chatOpen);
    if (chatOpen && panel) panel.classList.remove('open');
  }

  function observeInternalChat() {
    syncWithInternalChat();
    var targets = [
      document.body,
      document.getElementById('icw-panel'),
      document.getElementById('icw-root')
    ].filter(Boolean);
    if (typeof MutationObserver !== 'undefined') {
      var obs = new MutationObserver(syncWithInternalChat);
      targets.forEach(function(el) {
        obs.observe(el, { attributes: true, attributeFilter: ['class'] });
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', observeInternalChat);
  } else {
    observeInternalChat();
  }
})();

function toggleVymAiChat() {
  var panel = document.getElementById('vymAiChatPanel');
  var isOpen = panel.classList.toggle('open');
  if (isOpen) {
    var rect = document.getElementById('visionLauncher').getBoundingClientRect();
    var pw = Math.min(340, window.innerWidth - 24);
    var ph = Math.min(430, window.innerHeight - 100);
    var left = rect.left - pw - 12;
    if (left < 12) left = rect.right + 12;
    if (left + pw > window.innerWidth - 12) left = window.innerWidth - pw - 12;
    var top = rect.top + (rect.height / 2) - (ph / 2);
    top = Math.max(12, Math.min(window.innerHeight - ph - 12, top));
    panel.style.left = left + 'px';
    panel.style.top = top + 'px';
    panel.style.right = 'auto';
    panel.style.bottom = 'auto';
  }
}

function vymAiQuick(txt) {
  document.getElementById('vymAiInput').value = txt;
  vymAiSend();
}

function vymAiSend() {
  var inp = document.getElementById('vymAiInput');
  var q = inp.value.trim();
  if (!q) return;
  var box = document.getElementById('vymAiMessages');
  var esc = $('<div>').text(q).html();
  box.innerHTML += '<div class="ai-msg user">' + esc + '</div>';
  inp.value = '';
  box.scrollTop = box.scrollHeight;
  if (typeof window.setVisionBerpikir === 'function') window.setVisionBerpikir(true);

  $.ajax({
    url: '<?= base_url("ai_assistant/ask") ?>',
    method: 'POST',
    dataType: 'JSON',
    data: { question: q, csrf_token: typeof token !== 'undefined' ? token : '' },
    complete: function() {
      if (typeof window.setVisionBerpikir === 'function') window.setVisionBerpikir(false);
    },
    success: function(res) {
      var reply = (res && res.reply) ? res.reply : 'Maaf, terjadi kendala.';
      box.innerHTML += '<div class="ai-msg bot">' + reply + '</div>';
      box.scrollTop = box.scrollHeight;
    },
    error: function() {
      box.innerHTML += '<div class="ai-msg bot">Gagal menghubungi asisten.</div>';
      box.scrollTop = box.scrollHeight;
    }
  });
}

// Pengingat Makan Siang: muncul pop-up kecil pukul 12.00 - 12.29 WIB, hilang pukul 12.30 WIB
(function() {
  function checkLunchReminder() {
    var bubble = document.getElementById('visionLunchBubble');
    if (!bubble) return;
    var now = new Date();
    var wibStr = now.toLocaleString('en-US', { timeZone: 'Asia/Jakarta', hour12: false });
    var parts = wibStr.split(', ')[1].split(':');
    var hour = parseInt(parts[0], 10);
    var minute = parseInt(parts[1], 10);

    if (hour === 12 && minute < 30) {
      if (bubble.style.display === 'none') {
        bubble.style.display = 'block';
        if (typeof window.playVisionAnim === 'function') window.playVisionAnim();
      }
    } else {
      bubble.style.display = 'none';
    }
  }
  checkLunchReminder();
  setInterval(checkLunchReminder, 15000);
})();
</script>
