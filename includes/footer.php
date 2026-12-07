</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <div>
      <strong><?= e(config('site_name')) ?></strong>
      <span class="muted">· a PHP &amp; MySQL multi-user blog</span>
    </div>
    <div class="muted">&copy; <?= date('Y') ?> · Built with PHP 8, MySQL and vanilla JavaScript</div>
  </div>
</footer>

<!-- Command palette (Ctrl/Cmd + K, or press "/") -->
<div id="palette" class="palette" hidden>
  <div class="palette-backdrop" data-close></div>
  <div class="palette-box" role="dialog" aria-modal="true" aria-label="Search posts">
    <div class="palette-input">
      <?= icon('search', 18) ?>
      <input id="palette-q" type="text" placeholder="Search posts, topics, authors…" autocomplete="off" spellcheck="false">
      <kbd>Esc</kbd>
    </div>
    <ul id="palette-results" class="palette-results" role="listbox"></ul>
    <div class="palette-foot"><span><kbd>↑</kbd><kbd>↓</kbd> navigate</span><span><kbd>Enter</kbd> open</span></div>
  </div>
</div>

<button id="to-top" class="to-top" type="button" aria-label="Back to top"><?= icon('arrow', 18) ?></button>
<canvas id="confetti" aria-hidden="true"></canvas>
<script src="<?= e(url('assets/app.js')) ?>" defer></script>
</body>
</html>
