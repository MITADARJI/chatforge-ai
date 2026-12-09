(function () {
  'use strict';

  var currentScript = document.currentScript;
  if (!currentScript) {
    var scripts = document.getElementsByTagName('script');
    for (var i = scripts.length - 1; i >= 0; i--) {
      if (scripts[i].getAttribute('data-chatbot-id')) {
        currentScript = scripts[i];
        break;
      }
    }
  }
  if (!currentScript) return;

  var publicId = (currentScript.getAttribute('data-chatbot-id') || '').trim();
  if (!/^cb_[a-f0-9]{16,48}$/.test(publicId)) return;

  var scriptUrl = new URL(currentScript.src, window.location.href);
  var defaultBase = scriptUrl.origin + scriptUrl.pathname.replace(/\/widget\.js$/i, '');
  var apiBase = (currentScript.getAttribute('data-api-base') || defaultBase).replace(/\/$/, '');

  function safeAssetUrl(path) {
    if (!path || typeof path !== 'string') return null;
    var trimmed = path.trim();
    if (trimmed.indexOf('/') === 0 && trimmed.indexOf('//') !== 0) {
      return apiBase + trimmed;
    }
    try {
      var parsed = new URL(trimmed);
      if (parsed.protocol === 'https:' || parsed.protocol === 'http:') {
        return parsed.href;
      }
    } catch (_err) {
      return null;
    }
    return null;
  }

  function safeHex(val, fallback) {
    return typeof val === 'string' && /^#[0-9A-Fa-f]{6}$/.test(val.trim()) ? val.trim() : fallback;
  }

  function getOrCreateVisitorId() {
    var key = 'cf_visitor_id';
    try {
      var existing = window.localStorage.getItem(key);
      if (existing) return existing;
      var generated = 'vis_' + Math.random().toString(16).slice(2) + Date.now().toString(16);
      window.localStorage.setItem(key, generated);
      return generated;
    } catch (_e) {
      return 'vis_' + Math.random().toString(16).slice(2);
    }
  }

  function getStoredConvToken() {
    try {
      return window.sessionStorage.getItem('cf_conv_' + publicId) || '';
    } catch (_e) {
      return '';
    }
  }

  function setStoredConvToken(token) {
    if (!token) return;
    try {
      window.sessionStorage.setItem('cf_conv_' + publicId, token);
    } catch (_e) {
      // ignore storage quota errors
    }
  }

  var visitorId = getOrCreateVisitorId();
  var conversationToken = getStoredConvToken();

  fetch(apiBase + '/api/widget/config?public_id=' + encodeURIComponent(publicId), {
    method: 'GET',
    mode: 'cors',
  })
    .then(function (res) {
      if (!res.ok) throw new Error('Widget unavailable');
      return res.json();
    })
    .then(function (data) {
      if (!data || !data.ok) return;
      mountWidget(data);
    })
    .catch(function () {
      // Silently stay unmounted if inactive or domain is not authorized
    });

  function mountWidget(cfg) {
    var app = cfg.appearance || {};
    var primary = safeHex(app.primary_color, '#1E40AF');
    var secondary = safeHex(app.secondary_color, '#E2E8F0');
    var headerBg = safeHex(app.header_bg_color, '#0F172A');
    var textColor = safeHex(app.text_color, '#0F172A');
    var chatBg = safeHex(app.chat_bg_color, '#FFFFFF');
    var isLeft = app.widget_position === 'bottom-left';
    var width = Math.max(300, Math.min(480, Number(app.widget_width) || 380));
    var height = Math.max(420, Math.min(720, Number(app.widget_height) || 560));

    var host = document.createElement('div');
    host.id = 'chatforge-widget-' + publicId;
    document.body.appendChild(host);

    var shadow = host.attachShadow({ mode: 'open' });

    var style = document.createElement('style');
    style.textContent =
      '@keyframes cfMsgIn { from { opacity: 0; transform: translateY(6px) scale(0.985); } to { opacity: 1; transform: translateY(0) scale(1); } }' +
      '@keyframes cfPanelIn { from { opacity: 0; transform: translateY(10px) scale(0.97); } to { opacity: 1; transform: translateY(0) scale(1); } }' +
      '@keyframes cfBounce { 0%, 80%, 100% { transform: translateY(0); opacity: 0.35; } 40% { transform: translateY(-4px); opacity: 1; } }' +
      ':host { all: initial; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }' +
      '.cf-wrap { position: fixed; bottom: 20px; ' + (isLeft ? 'left: 20px;' : 'right: 20px;') + ' z-index: 2147483000; display: flex; flex-direction: column; align-items: ' + (isLeft ? 'flex-start' : 'flex-end') + '; gap: 12px; }' +
      '.cf-panel { width: ' + width + 'px; max-width: calc(100vw - 32px); height: ' + height + 'px; max-height: calc(100vh - 100px); background: ' + chatBg + '; color: ' + textColor + '; border-radius: 14px; border: 1px solid #CBD5E1; box-shadow: 0 18px 42px rgba(15,23,42,0.18); display: none; flex-direction: column; overflow: hidden; }' +
      '.cf-panel.open { display: flex; animation: cfPanelIn 220ms cubic-bezier(0.22, 1, 0.36, 1) both; }' +
      '.cf-head { background: ' + headerBg + '; color: #FFFFFF; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; }' +
      '.cf-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }' +
      '.cf-logo { width: 32px; height: 32px; border-radius: 8px; object-fit: cover; background: rgba(255,255,255,0.15); flex-shrink: 0; }' +
      '.cf-title { font-size: 14px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }' +
      '.cf-sub { font-size: 11px; opacity: 0.78; }' +
      '.cf-close { background: transparent; border: none; color: #FFFFFF; font-size: 20px; cursor: pointer; padding: 2px 6px; line-height: 1; }' +
      '.cf-stream { flex: 1; overflow-y: auto; padding: 14px; display: flex; flex-direction: column; gap: 10px; background: ' + chatBg + '; scroll-behavior: smooth; }' +
      '.cf-msg { max-width: 85%; padding: 10px 13px; border-radius: 12px; font-size: 13px; line-height: 1.5; word-wrap: break-word; white-space: pre-line; animation: cfMsgIn 220ms cubic-bezier(0.22, 1, 0.36, 1) both; }' +
      '.cf-msg.bot { align-self: flex-start; background: ' + secondary + '; color: ' + textColor + '; border-bottom-left-radius: 4px; }' +
      '.cf-msg.visitor { align-self: flex-end; background: ' + primary + '; color: #FFFFFF; border-bottom-right-radius: 4px; }' +
      '.cf-typing { display: inline-flex; align-items: center; gap: 5px; padding: 11px 14px; min-height: 18px; }' +
      '.cf-typing-dot { width: 6px; height: 6px; border-radius: 999px; background: ' + textColor + '; opacity: 0.5; animation: cfBounce 1.15s infinite ease-in-out; }' +
      '.cf-typing-dot:nth-child(2) { animation-delay: 0.16s; }' +
      '.cf-typing-dot:nth-child(3) { animation-delay: 0.32s; }' +
      '.cf-sugs { padding: 8px 14px; border-top: 1px solid #E2E8F0; display: flex; flex-wrap: wrap; gap: 6px; background: #F8FAFC; }' +
      '.cf-sug-btn { font-size: 12px; padding: 5px 10px; border-radius: 999px; border: 1px solid #CBD5E1; background: #FFFFFF; color: ' + textColor + '; cursor: pointer; transition: border-color 140ms ease, color 140ms ease, transform 120ms ease; }' +
      '.cf-sug-btn:hover { border-color: ' + primary + '; color: ' + primary + '; }' +
      '.cf-sug-btn:active { transform: scale(0.97); }' +
      '.cf-lead-box { margin: 4px 0; padding: 12px; border-radius: 10px; border: 1px solid #CBD5E1; background: #F8FAFC; display: flex; flex-direction: column; gap: 8px; animation: cfMsgIn 220ms ease both; }' +
      '.cf-lead-box input, .cf-lead-box textarea { width: 100%; box-sizing: border-box; padding: 7px 9px; font-size: 12px; border: 1px solid #CBD5E1; border-radius: 6px; font-family: inherit; }' +
      '.cf-lead-submit { background: ' + primary + '; color: #FFFFFF; border: none; border-radius: 6px; padding: 8px 10px; font-size: 12px; font-weight: 600; cursor: pointer; }' +
      '.cf-form { padding: 10px 12px; border-top: 1px solid #E2E8F0; display: flex; gap: 8px; background: #FFFFFF; }' +
      '.cf-input { flex: 1; padding: 9px 11px; font-size: 13px; border: 1px solid #CBD5E1; border-radius: 8px; outline: none; font-family: inherit; color: #0F172A; }' +
      '.cf-input:focus { border-color: ' + primary + '; }' +
      '.cf-send { background: ' + primary + '; color: #FFFFFF; border: none; border-radius: 8px; padding: 0 14px; font-size: 13px; font-weight: 600; cursor: pointer; transition: opacity 150ms ease, transform 120ms ease; }' +
      '.cf-send:active { transform: scale(0.96); }' +
      '.cf-send:disabled { opacity: 0.6; cursor: not-allowed; }' +
      '.cf-foot { padding: 6px 12px; background: #F8FAFC; border-top: 1px solid #E2E8F0; display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #64748B; }' +
      '.cf-link-btn { background: none; border: none; color: ' + primary + '; font-size: 11px; font-weight: 600; cursor: pointer; padding: 0; }' +
      '.cf-launcher { width: 56px; height: 56px; border-radius: 999px; background: ' + primary + '; color: #FFFFFF; border: none; box-shadow: 0 10px 24px rgba(15,23,42,0.22); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 22px; transition: transform 160ms ease; }' +
      '.cf-launcher:hover { transform: scale(1.06); }';
    shadow.appendChild(style);

    var wrap = document.createElement('div');
    wrap.className = 'cf-wrap';

    var panel = document.createElement('div');
    panel.className = 'cf-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', cfg.name || 'Chat Widget');

    // Header
    var head = document.createElement('div');
    head.className = 'cf-head';
    var brand = document.createElement('div');
    brand.className = 'cf-brand';

    var logoSrc = safeAssetUrl(app.business_logo_path || app.bot_avatar_path);
    if (logoSrc) {
      var img = document.createElement('img');
      img.className = 'cf-logo';
      img.src = logoSrc;
      img.alt = '';
      brand.appendChild(img);
    }

    var titleWrap = document.createElement('div');
    var titleEl = document.createElement('div');
    titleEl.className = 'cf-title';
    titleEl.textContent = cfg.name || 'Support Assistant';
    var subEl = document.createElement('div');
    subEl.className = 'cf-sub';
    subEl.textContent = 'Instant Answers';
    titleWrap.appendChild(titleEl);
    titleWrap.appendChild(subEl);
    brand.appendChild(titleWrap);

    var closeBtn = document.createElement('button');
    closeBtn.className = 'cf-close';
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Close chat');
    closeBtn.textContent = '×';

    head.appendChild(brand);
    head.appendChild(closeBtn);
    panel.appendChild(head);

    // Stream
    var stream = document.createElement('div');
    stream.className = 'cf-stream';
    panel.appendChild(stream);

    function appendMessage(sender, text) {
      var bubble = document.createElement('div');
      bubble.className = 'cf-msg ' + (sender === 'visitor' ? 'visitor' : 'bot');
      bubble.textContent = text;
      stream.appendChild(bubble);
      stream.scrollTop = stream.scrollHeight;
    }

    appendMessage('bot', cfg.welcome_message || 'Hello! How can I help you today?');

    var leadShown = false;
    function showLeadForm() {
      if (leadShown || !cfg.lead_capture || !cfg.lead_capture.enabled) return;
      leadShown = true;

      var box = document.createElement('form');
      box.className = 'cf-lead-box';

      var heading = document.createElement('div');
      heading.style.fontWeight = '700';
      heading.style.fontSize = '12px';
      heading.textContent = 'Leave your contact details';

      var nameIn = document.createElement('input');
      nameIn.type = 'text';
      nameIn.placeholder = 'Your name *';
      nameIn.required = true;

      var emailIn = document.createElement('input');
      emailIn.type = 'email';
      emailIn.placeholder = 'Email address *';
      emailIn.required = true;

      var phoneIn = document.createElement('input');
      phoneIn.type = 'tel';
      phoneIn.placeholder = 'Phone (optional)';

      var msgIn = document.createElement('textarea');
      msgIn.rows = 2;
      msgIn.placeholder = 'How can our team help?';

      var statusEl = document.createElement('div');
      statusEl.style.fontSize = '11px';

      var submitBtn = document.createElement('button');
      submitBtn.type = 'submit';
      submitBtn.className = 'cf-lead-submit';
      submitBtn.textContent = 'Send Contact Details';

      box.appendChild(heading);
      box.appendChild(nameIn);
      box.appendChild(emailIn);
      box.appendChild(phoneIn);
      box.appendChild(msgIn);
      box.appendChild(statusEl);
      box.appendChild(submitBtn);

      box.addEventListener('submit', function (ev) {
        ev.preventDefault();
        submitBtn.disabled = true;
        fetch(apiBase + '/api/widget/lead', {
          method: 'POST',
          mode: 'cors',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            public_id: publicId,
            conversation_token: conversationToken,
            name: nameIn.value.trim(),
            email: emailIn.value.trim(),
            phone: phoneIn.value.trim(),
            message: msgIn.value.trim(),
          }),
        })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.ok) {
              box.remove();
              appendMessage('bot', res.message || 'Thank you! Our team will be in touch soon.');
            } else {
              statusEl.style.color = '#B91C1C';
              statusEl.textContent = (res && res.error) || 'Please check your details.';
              submitBtn.disabled = false;
            }
          })
          .catch(function () {
            statusEl.style.color = '#B91C1C';
            statusEl.textContent = 'Network error. Please try again.';
            submitBtn.disabled = false;
          });
      });

      stream.appendChild(box);
      stream.scrollTop = stream.scrollHeight;
    }

    if (cfg.lead_capture && cfg.lead_capture.enabled && cfg.lead_capture.trigger_mode === 'before_chat') {
      showLeadForm();
    }

    // Suggested Questions
    if (Array.isArray(app.suggested_questions) && app.suggested_questions.length > 0) {
      var sugs = document.createElement('div');
      sugs.className = 'cf-sugs';
      app.suggested_questions.forEach(function (q) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cf-sug-btn';
        btn.textContent = q;
        btn.addEventListener('click', function () {
          sendMessage(q);
        });
        sugs.appendChild(btn);
      });
      panel.appendChild(sugs);
    }

    // Input Form
    var form = document.createElement('form');
    form.className = 'cf-form';
    var input = document.createElement('input');
    input.className = 'cf-input';
    input.type = 'text';
    input.maxLength = 500;
    input.placeholder = app.input_placeholder || 'Type your question...';
    var sendBtn = document.createElement('button');
    sendBtn.className = 'cf-send';
    sendBtn.type = 'submit';
    sendBtn.textContent = 'Send';
    form.appendChild(input);
    form.appendChild(sendBtn);
    panel.appendChild(form);

    // Footer
    var foot = document.createElement('div');
    foot.className = 'cf-foot';
    var footText = document.createElement('span');
    footText.textContent = 'Powered by ChatForge AI';
    foot.appendChild(footText);
    if (cfg.lead_capture && cfg.lead_capture.enabled) {
      var leadBtn = document.createElement('button');
      leadBtn.type = 'button';
      leadBtn.className = 'cf-link-btn';
      leadBtn.textContent = 'Contact Team';
      leadBtn.addEventListener('click', showLeadForm);
      foot.appendChild(leadBtn);
    }
    panel.appendChild(foot);

    var typingNode = null;
    function showTypingIndicator() {
      hideTypingIndicator();
      var bubble = document.createElement('div');
      bubble.className = 'cf-msg bot cf-typing';
      bubble.setAttribute('role', 'status');
      bubble.setAttribute('aria-label', 'Assistant is typing');
      for (var d = 0; d < 3; d++) {
        var dot = document.createElement('span');
        dot.className = 'cf-typing-dot';
        bubble.appendChild(dot);
      }
      typingNode = bubble;
      stream.appendChild(bubble);
      stream.scrollTop = stream.scrollHeight;
    }

    function hideTypingIndicator() {
      if (typingNode && typingNode.parentNode) {
        typingNode.parentNode.removeChild(typingNode);
      }
      typingNode = null;
    }

    function sendMessage(text) {
      var clean = (text || '').trim();
      if (!clean) return;
      appendMessage('visitor', clean);
      input.value = '';
      sendBtn.disabled = true;
      showTypingIndicator();

      var minDelay = new Promise(function (resolve) { setTimeout(resolve, 460); });
      var req = fetch(apiBase + '/api/widget/message', {
        method: 'POST',
        mode: 'cors',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          public_id: publicId,
          visitor_id: visitorId,
          conversation_token: conversationToken || null,
          message: clean,
        }),
      }).then(function (r) { return r.json(); });

      Promise.all([req, minDelay])
        .then(function (results) {
          hideTypingIndicator();
          var res = results[0];
          if (res && res.ok) {
            if (res.conversation_token) {
              conversationToken = res.conversation_token;
              setStoredConvToken(conversationToken);
            }
            appendMessage('bot', res.reply || 'No response available.');
            if (res.prompt_lead) {
              showLeadForm();
            }
          } else {
            appendMessage('bot', (res && res.error) || 'Unable to process your question right now.');
          }
        })
        .catch(function () {
          hideTypingIndicator();
          appendMessage('bot', 'Connection error. Please try again in a moment.');
        })
        .finally(function () {
          sendBtn.disabled = false;
        });
    }

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      sendMessage(input.value);
    });

    // Launcher Button
    var launcher = document.createElement('button');
    launcher.className = 'cf-launcher';
    launcher.type = 'button';
    launcher.setAttribute('aria-label', 'Open chat');
    launcher.textContent = '💬';

    launcher.addEventListener('click', function () {
      panel.classList.toggle('open');
      if (panel.classList.contains('open')) {
        input.focus();
      }
    });
    closeBtn.addEventListener('click', function () {
      panel.classList.remove('open');
    });

    wrap.appendChild(panel);
    wrap.appendChild(launcher);
    shadow.appendChild(wrap);
  }
})();
