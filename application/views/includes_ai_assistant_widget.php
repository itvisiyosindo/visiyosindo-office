<style>
  .ai-avatar-launcher {
    position: fixed;
    bottom: 24px;
    right: 96px;
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    z-index: 9990;
  }
  .ai-avatar-circle {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563eb 0%, #1e3a8a 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
    border: 2.5px solid #ffffff;
    position: relative;
    transition: transform 0.2s;
  }
  .ai-avatar-circle:hover { transform: scale(1.06); }
  .ai-status-dot {
    width: 12px; height: 12px; background: #10b981; border: 2px solid #fff;
    border-radius: 50%; position: absolute; bottom: 1px; right: 1px;
  }
  .ai-chat-panel {
    position: fixed; bottom: 90px; right: 96px; width: 350px; max-width: calc(100vw - 32px);
    height: 460px; max-height: calc(100vh - 120px); background: #ffffff; border-radius: 16px;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.22); border: 1px solid #e2e8f0;
    display: none; flex-direction: column; overflow: hidden; z-index: 9991;
  }
  .ai-chat-panel.open { display: flex; }
  .ai-chat-header {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
    color: #fff; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center;
  }
  .ai-chat-messages {
    flex: 1; padding: 12px; overflow-y: auto; background: #f8fafc;
    display: flex; flex-direction: column; gap: 8px;
  }
  .ai-msg { max-width: 85%; padding: 9px 12px; border-radius: 12px; font-size: 12.5px; line-height: 1.45; }
  .ai-msg.bot { align-self: flex-start; background: #fff; border: 1px solid #e2e8f0; color: #0f172a; }
  .ai-msg.user { align-self: flex-end; background: #2563eb; color: #fff; }
  .ai-quick-actions {
    padding: 8px 10px; background: #fff; border-top: 1px solid #e2e8f0;
    display: flex; gap: 5px; flex-wrap: wrap;
  }
  .ai-quick-chip {
    background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 12px;
    padding: 3px 9px; font-size: 11px; font-weight: 600; color: #334155; cursor: pointer;
  }
  .ai-quick-chip:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
  .ai-chat-input-wrap { padding: 8px 10px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; gap: 6px; }
  .ai-chat-input {
    flex: 1; border: 1px solid #cbd5e1; border-radius: 18px; padding: 7px 12px; font-size: 12.5px; outline: none;
  }
  .ai-send-btn {
    width: 34px; height: 34px; border-radius: 50%; border: none; background: #2563eb; color: #fff; cursor: pointer;
  }
  @keyframes vyraBlink {
    0%, 92%, 100% { transform: scaleY(1); }
    96% { transform: scaleY(0.1); }
  }
  .vyra-eye { transform-origin: center; animation: vyraBlink 4s infinite; }
</style>

<div class="ai-avatar-launcher" onclick="toggleVymAiChat()" title="VYRA — Asisten Kerja Cerdas VYM">
  <div class="ai-avatar-circle" style="padding:0; overflow:hidden;">
    <svg viewBox="0 0 64 64" width="54" height="54" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="vyraBg" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0%" stop-color="#3b82f6"/>
          <stop offset="100%" stop-color="#1e3a8a"/>
        </linearGradient>
      </defs>
      <circle cx="32" cy="32" r="32" fill="url(#vyraBg)"/>
      <!-- Hair back -->
      <path d="M16 32 C16 16, 48 16, 48 32 L48 44 C48 46, 16 46, 16 44 Z" fill="#0f172a"/>
      <!-- Shoulders / Collar -->
      <path d="M14 60 C14 48, 50 48, 50 60 Z" fill="#ffffff"/>
      <path d="M26 50 L32 58 L38 50 Z" fill="#2563eb"/>
      <!-- Face -->
      <circle cx="32" cy="31" r="13" fill="#fde6d8"/>
      <!-- Hair bangs -->
      <path d="M19 29 C20 18, 44 18, 45 29 C40 23, 24 23, 19 29 Z" fill="#1e293b"/>
      <!-- Headset -->
      <path d="M17 31 C17 17, 47 17, 47 31" fill="none" stroke="#60a5fa" stroke-width="2.5"/>
      <rect x="14" y="27" width="4" height="9" rx="2" fill="#38bdf8"/>
      <rect x="46" y="27" width="4" height="9" rx="2" fill="#38bdf8"/>
      <!-- Eyes & Smile -->
      <circle class="vyra-eye" cx="27" cy="31" r="1.8" fill="#0f172a"/>
      <circle class="vyra-eye" cx="37" cy="31" r="1.8" fill="#0f172a"/>
      <path d="M28 36 Q32 39.5 36 36" fill="none" stroke="#b45309" stroke-width="1.6" stroke-linecap="round"/>
    </svg>
    <span class="ai-status-dot"></span>
  </div>
</div>

<div class="ai-chat-panel" id="vymAiChatPanel">
  <div class="ai-chat-header">
    <div style="display:flex;align-items:center;gap:10px;">
      <svg viewBox="0 0 64 64" width="34" height="34" xmlns="http://www.w3.org/2000/svg" style="border-radius:50%;border:1.5px solid rgba(255,255,255,0.6);">
        <circle cx="32" cy="32" r="32" fill="#1e40af"/>
        <path d="M14 60 C14 48, 50 48, 50 60 Z" fill="#ffffff"/>
        <circle cx="32" cy="31" r="13" fill="#fde6d8"/>
        <path d="M19 29 C20 18, 44 18, 45 29 C40 23, 24 23, 19 29 Z" fill="#1e293b"/>
        <circle cx="27" cy="31" r="1.8" fill="#0f172a"/>
        <circle cx="37" cy="31" r="1.8" fill="#0f172a"/>
        <path d="M28 36 Q32 39.5 36 36" fill="none" stroke="#b45309" stroke-width="1.6" stroke-linecap="round"/>
      </svg>
      <div>
        <div style="font-size:13.5px; font-weight:700;">VYRA</div>
        <div style="font-size:10.5px; opacity:0.85;">Visi Yosindo Responsive Assistant</div>
      </div>
    </div>
    <button type="button" onclick="toggleVymAiChat()" style="background:none;border:none;color:#fff;font-size:16px;cursor:pointer;"><i class="fas fa-times"></i></button>
  </div>
  <div class="ai-chat-messages" id="vymAiMessages">
    <div class="ai-msg bot">Halo <strong><?= htmlspecialchars(sessNama()) ?></strong>! Ada yang bisa saya bantu hari ini?</div>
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

<script>
function toggleVymAiChat() {
  document.getElementById('vymAiChatPanel').classList.toggle('open');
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
</script>
