<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<style>
.cmdpal-settings-card { padding: 24px 28px; max-width: 720px; }
.cmdpal-shortcut-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-top: 16px; }
.cmdpal-shortcut-card {
  border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px;
  cursor: pointer; transition: all .12s ease; display: flex; align-items: center; gap: 14px;
}
.cmdpal-shortcut-card:hover { border-color: #cbd5e1; background: #fafafa; }
.cmdpal-shortcut-card.selected { border-color: #3b82f6; background: #eff6ff; }
.cmdpal-shortcut-card input { display: none; }
.cmdpal-shortcut-card .keys { display: flex; gap: 4px; }
.cmdpal-shortcut-card kbd {
  background: #fff; border: 1px solid #e2e8f0; border-bottom-width: 2px;
  padding: 4px 9px; border-radius: 5px; font-family: ui-monospace, monospace;
  font-size: 12px; font-weight: 600; color: #475569;
}
.cmdpal-shortcut-card .label { color: #0f172a; font-weight: 500; font-size: 13px; }
.cmdpal-shortcut-card .sub { color: #64748b; font-size: 12px; }
</style>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body cmdpal-settings-card">
            <h3 class="no-mtop"><i class="fa-solid fa-keyboard"></i> <?= htmlspecialchars($title); ?></h3>
            <p class="text-muted"><?= _l('cmdpal_settings_intro'); ?></p>

            <?php echo form_open(); ?>
              <h5 style="margin-top:18px;"><?= _l('cmdpal_shortcut_label'); ?></h5>
              <div class="cmdpal-shortcut-grid">
                <?php
                $opts = [
                  'cmd_k'      => [['⌘','K'], ['Ctrl','K']],
                  'cmd_p'      => [['⌘','P'], ['Ctrl','P']],
                  'alt_k'      => [['Alt','K']],
                  'alt_space'  => [['Alt','Space']],
                  'ctrl_space' => [['Ctrl','Space']],
                ];
                foreach ($opts as $val => $combos):
                  $isMacAndOther = count($combos) > 1;
                ?>
                  <label class="cmdpal-shortcut-card <?= $shortcut === $val ? 'selected' : ''; ?>" onclick="document.querySelectorAll('.cmdpal-shortcut-card').forEach(c=>c.classList.remove('selected')); this.classList.add('selected');">
                    <input type="radio" name="shortcut" value="<?= $val; ?>" <?= $shortcut === $val ? 'checked' : ''; ?>>
                    <div class="keys">
                      <?php foreach ($combos[0] as $k): ?><kbd><?= htmlspecialchars($k); ?></kbd><?php endforeach; ?>
                    </div>
                    <div style="flex:1;">
                      <div class="label"><?= htmlspecialchars(_l('cmdpal_shortcut_'.$val)); ?></div>
                      <?php if ($isMacAndOther): ?>
                        <div class="sub"><?= htmlspecialchars(implode(' + ', $combos[1])); ?> (Windows/Linux)</div>
                      <?php endif; ?>
                    </div>
                  </label>
                <?php endforeach; ?>
              </div>

              <hr style="margin: 24px 0;">
              <button class="btn btn-info" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= _l('cmdpal_save'); ?></button>
            <?php echo form_close(); ?>

            <hr style="margin: 28px 0 18px;">
            <h5><?= _l('cmdpal_for_developers'); ?></h5>
            <p class="text-muted" style="font-size:12px;"><?= _l('cmdpal_hook_help'); ?></p>
            <pre style="background:#f8fafc;padding:14px;border-radius:8px;font-size:12px;color:#475569;">// Add custom quick actions
hooks()->add_filter('cmdpal_extra_actions', function ($actions) {
    $actions[] = [
        'type' => 'action',
        'icon' => 'fa-solid fa-bolt',
        'label'=> 'Run my custom thing',
        'sub'  => '',
        'url'  => admin_url('my_module/do_thing'),
    ];
    return $actions;
});

// Add live search results from your own module
hooks()->add_filter('cmdpal_extra_results', function ($results, $query) {
    // … your custom SQL queries …
    return $results;
}, 10, 2);</pre>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
</body>
</html>
