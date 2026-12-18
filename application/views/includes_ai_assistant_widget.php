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
</style>

<div class="ai-avatar-launcher" onclick="toggleVymAiChat()" title="VISION — Asisten Kerja Office">
  <div class="ai-avatar-circle">
    <i class="fas fa-robot"></i>
    <span class="ai-status-dot"></span>
  </div>
</div>

<div class="ai-chat-panel" id="vymAiChatPanel">
  <div class="ai-chat-header">
    <div>
      <div style="font-size:13.5px; font-weight:700;"><i class="fas fa-robot mr-1"></i> VISION</div>
      <div style="font-size:10.5px; opacity:0.85;">Asisten Kerja Cerdas VYM</div>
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
