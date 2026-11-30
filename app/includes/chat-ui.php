<?php
/* Shared chat markup (filled in by assets/js/chat.js). Expects: $chatCfg (array), $chatNewBtn, $chatBlank */
?>
<div class="chat-shell <?= !empty($chatCfg['convId']) ? 'has-conv' : '' ?>" id="chatShell">
  <aside class="chat-side">
    <div class="chat-side-head"><h2>Conversations</h2><?= $chatNewBtn ?></div>
    <div class="chat-search"><i class="bi bi-search"></i><input id="chatSearch" type="search" placeholder="Search conversations" aria-label="Search conversations" autocomplete="off"></div>
    <div class="chat-list" id="chatList"></div>
  </aside>
  <section class="chat-main">
    <div class="chat-blank" id="chatBlank"><i class="bi bi-chat-dots"></i><?= e($chatBlank) ?></div>
    <div class="chat-view" id="chatView">
      <header class="chat-head">
        <a class="chat-back d-lg-none" id="chatBack" href="<?= url($chatCfg['base']) ?>" aria-label="Back to conversations"><i class="bi bi-arrow-left"></i></a>
        <span class="chat-avatar" id="chatHeadAvatar"></span>
        <div class="flex-grow-1 chat-head-text"><strong id="chatTitle"></strong><small id="chatSub"></small></div>
        <span class="chat-status" id="chatStatus"></span>
        <a class="btn btn-sm btn-outline-royal" id="chatRef" href="#" hidden></a>
        <?php if ($chatCfg['role'] === 'admin'): ?><button class="btn btn-sm btn-outline-secondary" id="chatToggle" type="button">Close</button><?php endif; ?>
      </header>
      <div class="chat-msgs" id="chatMsgs" aria-live="polite"></div>
      <form class="chat-input" id="chatForm" autocomplete="off">
        <textarea id="chatInput" rows="1" maxlength="3000" placeholder="Write a message..." aria-label="Write a message"></textarea>
        <button class="btn btn-royal px-4" id="chatSend" type="submit" disabled><i class="bi bi-send-fill me-1"></i> Send</button>
        <div class="chat-hint"><span>Press Enter to send. Shift+Enter for a new line. Please do not share passwords.</span><span id="chatCount">0 / 3000</span></div>
      </form>
    </div>
  </section>
</div>
<script>window.CHAT = <?= json_encode($chatCfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
