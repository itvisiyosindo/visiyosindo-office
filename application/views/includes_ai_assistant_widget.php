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
    position: fixed; bottom: 20px; left: 20px;
    cursor: grab; z-index: 9990; user-select: none;
  }
  .ai-avatar-launcher.dragging { cursor: grabbing; }
  .ai-chat-panel {
    position: fixed; bottom: 90px; right: 92px; width: 340px; max-width: calc(100vw - 24px);
    height: 430px; max-height: calc(100vh - 100px); background: #ffffff; border-radius: 16px;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.22); border: 1px solid #e2e8f0;
    display: none; flex-direction: column; overflow: hidden; z-index: 9991;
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
</style>

<div class="ai-avatar-launcher" id="visionLauncher" title="VISION — Asisten Kerja Cerdas VYM">
  <div id="visionLunchBubble" style="display:none; position:absolute; bottom:105%; left:0; width:220px; background:#ffffff; color:#0f172a; font-size:11.5px; line-height:1.4; padding:8px 11px; border-radius:12px; box-shadow:0 8px 20px rgba(15,23,42,0.18); border:1px solid #cbd5e1; z-index:9992;">
    <div style="font-weight:700; color:#1e3a8a; margin-bottom:2px;">🍱 Waktunya Makan Siang!</div>
    Jangan lupa makan siang ya <strong><?= htmlspecialchars(sessNama()) ?></strong>, supaya tetap semangat kerja sampai pulang! 💪
  </div>
  <div id="vision3dCanvas" style="position:relative; width:125px; height:125px;"></div>
</div>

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
  renderer.setSize(125, 125);
  renderer.setPixelRatio(window.devicePixelRatio);
  container.appendChild(renderer.domElement);

  scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.8));
  const dir = new THREE.DirectionalLight(0xffffff, 2.0);
  dir.position.set(3, 5, 4);
  scene.add(dir);

  let mixer = null, actions = [], modelRef = null, baseY = 0, waveTime = 0;
  const clock = new THREE.Clock();

  function playAllOnce() {
    waveTime = 1.6;
    actions.forEach((act) => {
      act.reset();
      act.setLoop(THREE.LoopOnce, 1);
      act.play();
    });
  }

  new GLTFLoader().load('<?= base_url("assets/img/VYRA.glb") ?>', (gltf) => {
    const model = gltf.scene;
    const box = new THREE.Box3().setFromObject(model);
    const size = box.getSize(new THREE.Vector3()).length();
    const center = box.getCenter(new THREE.Vector3());
    model.position.sub(center);
    baseY = model.position.y;
    modelRef = model;
    scene.add(model);
    camera.position.set(0, 0.2, size * 1.35);
    camera.lookAt(0, 0, 0);

    if (gltf.animations && gltf.animations.length > 0) {
      mixer = new THREE.AnimationMixer(model);
      actions = gltf.animations.map((clip) => mixer.clipAction(clip));
      window.playVisionAnim = playAllOnce;
    }

    renderer.render(scene, camera);
    const portraitImg = document.getElementById('visionHeaderPortrait');
    if (portraitImg) portraitImg.src = renderer.domElement.toDataURL('image/png');
  });

  function animate() {
    requestAnimationFrame(animate);
    const delta = clock.getDelta();
    if (mixer) mixer.update(delta);
    if (modelRef) {
      if (waveTime > 0) {
        waveTime = Math.max(0, waveTime - delta);
        const p = (1.6 - waveTime) * 10;
        modelRef.rotation.z = Math.sin(p) * 0.16;
        modelRef.rotation.y = Math.sin(p * 0.5) * 0.22;
        modelRef.position.y = baseY + Math.abs(Math.sin(p * 0.5)) * 0.08;
      } else {
        modelRef.rotation.z *= 0.85;
        modelRef.rotation.y *= 0.85;
        modelRef.position.y = baseY + Math.sin(clock.elapsedTime * 2.2) * 0.04;
      }
    }
    renderer.render(scene, camera);
  }
  animate();
}
</script>

<script>
(function() {
  var launcher = document.getElementById('visionLauncher');
  var isDragging = false, hasMoved = false, startX, startY, origLeft, origTop;

  launcher.addEventListener('mousedown', function(e) {
    isDragging = true;
    hasMoved = false;
    launcher.classList.add('dragging');
    var rect = launcher.getBoundingClientRect();
    launcher.style.left = rect.left + 'px';
    launcher.style.top = rect.top + 'px';
    launcher.style.right = 'auto';
    launcher.style.bottom = 'auto';
    startX = e.clientX;
    startY = e.clientY;
    origLeft = rect.left;
    origTop = rect.top;
  });

  document.addEventListener('mousemove', function(e) {
    if (!isDragging) return;
    var dx = e.clientX - startX;
    var dy = e.clientY - startY;
    if (Math.abs(dx) > 4 || Math.abs(dy) > 4) hasMoved = true;
    launcher.style.left = Math.max(10, Math.min(window.innerWidth - 130, origLeft + dx)) + 'px';
    launcher.style.top = Math.max(10, Math.min(window.innerHeight - 130, origTop + dy)) + 'px';
  });

  document.addEventListener('mouseup', function() {
    if (!isDragging) return;
    isDragging = false;
    launcher.classList.remove('dragging');
    if (!hasMoved) {
      if (typeof window.playVisionAnim === 'function') window.playVisionAnim();
      toggleVymAiChat();
    }
  });
})();

function toggleVymAiChat() {
  var panel = document.getElementById('vymAiChatPanel');
  var isOpen = panel.classList.toggle('open');
  if (isOpen) {
    var rect = document.getElementById('visionLauncher').getBoundingClientRect();
    var pw = 340, ph = 430;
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

  $.ajax({
    url: '<?= base_url("ai_assistant/ask") ?>',
    method: 'POST',
    dataType: 'JSON',
    data: { question: q, csrf_token: typeof token !== 'undefined' ? token : '' },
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
