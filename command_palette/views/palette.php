<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div id="cmdpal-backdrop" style="display:none;">
  <div id="cmdpal" role="dialog" aria-modal="true" aria-label="Command palette">
    <div class="cmdpal-search">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input id="cmdpal-input" type="text" placeholder="<?= htmlspecialchars(_l('cmdpal_placeholder')); ?>" autocomplete="off" spellcheck="false">
      <kbd class="cmdpal-esc">ESC</kbd>
    </div>
    <div id="cmdpal-list" role="listbox"></div>
    <div class="cmdpal-footer">
      <span><kbd>↑</kbd><kbd>↓</kbd> <?= _l('cmdpal_navigate'); ?></span>
      <span><kbd>↵</kbd> <?= _l('cmdpal_open'); ?></span>
      <span><kbd>esc</kbd> <?= _l('cmdpal_close'); ?></span>
      <span class="cmdpal-hint"><?= _l('cmdpal_search_url'); ?></span>
    </div>
  </div>
</div>
<script>
  window.CMDPAL_SEARCH_URL = "<?= admin_url('command_palette/search'); ?>";
  window.CMDPAL_RECENT_URL = "<?= admin_url('command_palette/recent'); ?>";
  window.CMDPAL_TRACK_URL  = "<?= admin_url('command_palette/track'); ?>";
  window.CMDPAL_SHORTCUT   = "<?= htmlspecialchars($shortcut ?? 'cmd_k'); ?>";
</script>
