<?php
/**
 * Partial: First / Middle / Last name fields with the "No Middle Name" checkbox.
 * Used by every form that asks for a person's name.
 *
 * Variables set by the including form:
 *   array  $nameRecord   current values (first_name, middle_name, last_name) - may be empty
 *   bool   $nameEditing  true when an existing record is being edited
 *   string $nameIdPrefix (optional) prefix for the element ids when a page has several name forms
 *
 * Rules:
 *   - "No Middle Name" ticked  -> Middle Name is cleared, disabled and not required
 *   - editing a record without a middle name -> the box starts ticked
 */
$p        = (string) ($nameIdPrefix ?? '');
$first    = (string) ($nameRecord['first_name']  ?? '');
$middle   = (string) ($nameRecord['middle_name'] ?? '');
$last     = (string) ($nameRecord['last_name']   ?? '');

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($requestMethod === 'POST') {
    // An unchecked checkbox is not included in POST, so it correctly becomes false.
    $noMiddle = isset($_POST['no_middle_name']) && $_POST['no_middle_name'] === '1';
} elseif (!empty($nameEditing)) {
    // When editing, only check the box if the saved record has no middle name.
    $noMiddle = trim($middle) === '';
} else {
    // New records assume the student has a middle name.
    $noMiddle = false;
}

if ($noMiddle) {
    $middle = '';
}
?>
<div class="col-12" data-name-fields>
    <div class="row g-3">

        <!-- First name -->
        <div class="col-12 col-md-4">
            <label class="form-label" for="<?= e($p) ?>first_name">First Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= e($p) ?>first_name" name="first_name"
                   value="<?= e($first) ?>" maxlength="100" required autocomplete="given-name"
                   placeholder="e.g. Juan">
        </div>

        <!-- Middle name: the "No Middle Name" checkbox sits on the label line, directly above the box,
             so the three text boxes start on the same line -->
        <div class="col-12 col-md-4">
            <div class="name-label-row">
                <label class="form-label" for="<?= e($p) ?>middle_name">Middle Name</label>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="<?= e($p) ?>no_middle_name" name="no_middle_name"
                           value="1" <?= $noMiddle ? 'checked' : '' ?> data-no-middle>
                    <label class="form-check-label" for="<?= e($p) ?>no_middle_name">No Middle Name</label>
                </div>
            </div>
            <input type="text" class="form-control" id="<?= e($p) ?>middle_name" name="middle_name"
                   value="<?= e($middle) ?>" maxlength="100" autocomplete="additional-name"
                   placeholder="e.g. Santos" <?= $noMiddle ? 'disabled' : '' ?> data-middle-name>
        </div>

        <!-- Last name -->
        <div class="col-12 col-md-4">
            <label class="form-label" for="<?= e($p) ?>last_name">Last Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= e($p) ?>last_name" name="last_name"
                   value="<?= e($last) ?>" maxlength="100" required autocomplete="family-name"
                   placeholder="e.g. Dela Cruz">
        </div>
    </div>
</div>

<script>
(function () {
    function initNameFields() {
        document.querySelectorAll('[data-name-fields]').forEach(function (wrapper) {
            if (wrapper.dataset.nameFieldsInitialized === 'true') return;

            var checkbox = wrapper.querySelector('[data-no-middle]');
            var middleInput = wrapper.querySelector('[data-middle-name]');
            if (!checkbox || !middleInput) return;

            function updateMiddleNameField() {
                // Checked means the person has NO middle name.
                middleInput.disabled = checkbox.checked;

                if (checkbox.checked) {
                    middleInput.value = '';
                }
            }

            checkbox.addEventListener('change', function () {
                updateMiddleNameField();

                if (!checkbox.checked) {
                    middleInput.focus();
                }
            });

            // Initialize from the checkbox state rendered by PHP.
            updateMiddleNameField();
            wrapper.dataset.nameFieldsInitialized = 'true';
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNameFields);
    } else {
        initNameFields();
    }
})();
</script>
