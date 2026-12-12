<?php
/**
 * Theme Settings page (rendered by App\Controllers\ThemeController::editor).
 *
 * @var array       $choices  current ['background_color' => '#..', 'button_color' => '#..']
 * @var array       $defaults default colours (used by the Reset button)
 * @var string      $error    validation message
 * @var array|null  $flash    one-time success message
 */

include BASE_PATH . '/views/layouts/header.php';
?>

<div class="ui-page ui-page-narrow">

    <header class="ui-page-head">
        <div>
            <p class="ui-eyebrow">Administrator</p>
            <h1 class="ui-title">Theme Settings</h1>
            <p class="ui-subtitle">Choose the page background and the button color. Everything else adapts automatically.</p>
        </div>
    </header>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-success" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="ui-grid-2">

        <!-- ===== Settings form ===== -->
        <section class="ui-card">
            <form method="post" id="themeForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">

                <div class="ui-card-body ui-stack">

                    <div class="ui-field">
                        <label class="form-label" for="background_text">Background color</label>
                        <div class="ui-color-row">
                            <input type="color" id="background_picker" value="<?= e($choices['background_color']) ?>" aria-label="Pick background color">
                            <input type="text" class="form-control" id="background_text" name="background_color"
                                   value="<?= e($choices['background_color']) ?>" maxlength="7" autocomplete="off"
                                   pattern="#[0-9A-Fa-f]{6}">
                        </div>
                        <div class="form-text">The color behind all pages. Dark colors switch the text to light automatically.</div>
                    </div>

                    <div class="ui-field">
                        <label class="form-label" for="button_text">Button color</label>
                        <div class="ui-color-row">
                            <input type="color" id="button_picker" value="<?= e($choices['button_color']) ?>" aria-label="Pick button color">
                            <input type="text" class="form-control" id="button_text" name="button_color"
                                   value="<?= e($choices['button_color']) ?>" maxlength="7" autocomplete="off"
                                   pattern="#[0-9A-Fa-f]{6}">
                        </div>
                        <div class="form-text">Used for buttons, the active menu item, links and highlights.</div>
                    </div>

                </div>

                <div class="ui-card-foot">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Save theme</button>
                    <button type="submit" class="btn btn-outline-secondary" name="action" value="reset" formnovalidate
                            data-confirm="Reset the theme to the default colors?"><i class="bi bi-arrow-counterclockwise"></i> Reset to default</button>
                </div>
            </form>
        </section>

        <!-- ===== Live preview (does not change the site until you save) ===== -->
        <section class="ui-card">
            <div class="ui-card-head"><h2 class="ui-card-title">Preview</h2></div>
            <div class="ui-card-body">
                <div class="theme-preview ui-scope" id="themePreview">
                    <div class="theme-preview-card">
                        <h3>Student List</h3>
                        <p>Search, view, and manage student information.</p>
                        <div class="theme-preview-actions">
                            <button type="button" class="btn btn-primary">Primary button</button>
                            <button type="button" class="btn btn-outline-secondary">Secondary</button>
                            <button type="button" class="btn btn-outline-primary">View</button>
                        </div>
                        <span class="ui-pill">Grade I</span>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

<script>
/* Keeps the color picker, the hex box and the preview in sync. */
(function () {
    var preview = document.getElementById('themePreview');
    var bg = { picker: document.getElementById('background_picker'), text: document.getElementById('background_text') };
    var bt = { picker: document.getElementById('button_picker'),     text: document.getElementById('button_text') };
    var HEX = /^#[0-9a-fA-F]{6}$/;

    function rgb(h) { return [1, 3, 5].map(function (i) { return parseInt(h.substr(i, 2), 16); }); }
    function luma(h) { var c = rgb(h); return (0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2]) / 255; }
    function mix(a, b, r) {
        var x = rgb(a), y = rgb(b);
        return '#' + [0, 1, 2].map(function (i) {
            return Math.round(x[i] + (y[i] - x[i]) * r).toString(16).padStart(2, '0');
        }).join('');
    }

    function paint() {
        if (!HEX.test(bg.text.value) || !HEX.test(bt.text.value)) { return; }
        var dark = luma(bg.text.value) < 0.45;
        var card = dark ? mix(bg.text.value, '#ffffff', 0.08) : '#ffffff';
        var text = dark ? '#f1f5f9' : '#172b4d';
        var vars = {
            '--theme-background': bg.text.value, '--theme-button': bt.text.value, '--theme-primary': bt.text.value,
            '--theme-card': card, '--theme-font': text, '--theme-text': text,
            '--theme-border': dark ? mix(bg.text.value, '#ffffff', 0.18) : mix(bg.text.value, '#1e293b', 0.12),
            '--theme-on-primary': luma(bt.text.value) > 0.6 ? '#111827' : '#ffffff'
        };
        Object.keys(vars).forEach(function (k) { preview.style.setProperty(k, vars[k]); });
    }

    [bg, bt].forEach(function (pair) {
        pair.picker.addEventListener('input', function () { pair.text.value = pair.picker.value; paint(); });
        pair.text.addEventListener('input', function () {
            if (HEX.test(pair.text.value)) { pair.picker.value = pair.text.value; }
            paint();
        });
    });
    paint();
})();
</script>

<?php include BASE_PATH . '/views/layouts/footer.php'; ?>
