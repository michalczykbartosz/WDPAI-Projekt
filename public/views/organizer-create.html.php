<?php
$fieldError = static function (string $field) use ($errors, $t): string {
    if (!isset($errors[$field])) {
        return '';
    }

    return '<p class="form-error" id="' . $field . '-error">' . $t($errors[$field]) . '</p>';
};

$invalidAttributes = static fn (string $field): string => isset($errors[$field])
    ? ' aria-invalid="true" aria-describedby="' . $field . '-error"'
    : '';

$selected = static fn (string $field, string $value): string => $old[$field] === $value ? ' selected' : '';

// Ten sam formularz służy do tworzenia i edycji turnieju
$isEdit = $editedTournament !== null;
?>
<link rel="stylesheet" href="<?= $asset('/css/pages/forms.css') ?>">

<header class="page-header">
    <div class="page-header__text">
        <span class="eyebrow"><?= $t('nav.organizer') ?></span>
        <h1><?= $isEdit ? $t('organizer.edit_title') : $t('organizer.title') ?></h1>
        <p><?= $isEdit ? $t('organizer.edit_subtitle') : $t('organizer.subtitle') ?></p>
    </div>
</header>

<form action="<?= htmlspecialchars($formAction) ?>" method="post" class="organizer-form" novalidate data-validate>
    <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>

    <fieldset>
        <legend><?= $t('organizer.section.basic') ?></legend>

        <div class="form-field">
            <label for="name"><?= $t('organizer.name') ?></label>
            <input type="text" id="name" name="name" required
                   minlength="<?= $nameMinLength ?>" maxlength="<?= $nameMaxLength ?>"
                   placeholder="<?= $t('organizer.name_placeholder') ?>"
                   value="<?= htmlspecialchars($old['name']) ?>"<?= $invalidAttributes('name') ?>>
            <?= $fieldError('name') ?>
        </div>

        <div class="form-field">
            <label for="description"><?= $t('organizer.description') ?></label>
            <textarea id="description" name="description" rows="4" maxlength="<?= $descriptionMaxLength ?>"
                      placeholder="<?= $t('organizer.description_placeholder') ?>"<?= $invalidAttributes('description') ?>><?= htmlspecialchars($old['description']) ?></textarea>
            <?= $fieldError('description') ?>
        </div>
    </fieldset>

    <fieldset>
        <legend><?= $t('organizer.section.game') ?></legend>

        <div class="form-grid form-grid--3">
            <div class="form-field">
                <label for="starting_score"><?= $t('organizer.starting_score') ?></label>
                <select id="starting_score" name="starting_score" required<?= $invalidAttributes('starting_score') ?>>
                    <?php foreach ($startingScoreOptions as $score): ?>
                        <option value="<?= (int) $score ?>"<?= $selected('starting_score', (string) $score) ?>><?= (int) $score ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('starting_score') ?>
            </div>

            <div class="form-field">
                <label for="finish_rule"><?= $t('organizer.finish_rule') ?></label>
                <select id="finish_rule" name="finish_rule" required<?= $invalidAttributes('finish_rule') ?>>
                    <?php foreach ($finishRuleOptions as $rule): ?>
                        <option value="<?= htmlspecialchars($rule->value) ?>"<?= $selected('finish_rule', $rule->value) ?>><?= htmlspecialchars($rule->label()) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('finish_rule') ?>
            </div>

            <div class="form-field">
                <label for="max_players"><?= $t('organizer.max_players') ?></label>
                <select id="max_players" name="max_players" required<?= $invalidAttributes('max_players') ?>>
                    <?php foreach ($maxPlayersOptions as $players): ?>
                        <option value="<?= (int) $players ?>"<?= $selected('max_players', (string) $players) ?>><?= (int) $players ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('max_players') ?>
            </div>
        </div>

        <div class="form-field">
            <label for="bracket_format"><?= $t('organizer.bracket_format') ?></label>
            <select id="bracket_format" name="bracket_format" required aria-describedby="bracket_format-hint"<?= $invalidAttributes('bracket_format') ?>>
                <?php foreach ($bracketFormatOptions as $format): ?>
                    <option value="<?= htmlspecialchars($format->value) ?>"<?= $selected('bracket_format', $format->value) ?>><?= $t('bracket_format.' . $format->value) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="text-muted form-hint" id="bracket_format-hint"><?= $t('organizer.bracket_format_hint') ?></p>
            <?= $fieldError('bracket_format') ?>
        </div>

        <p class="text-muted form-hint" id="legs-hint"><?= $t('organizer.legs_hint') ?></p>
        <div class="form-grid form-grid--3">
            <?php foreach (['legs_to_win' => 'organizer.legs_early', 'semifinal_legs_to_win' => 'organizer.legs_semifinal', 'final_legs_to_win' => 'organizer.legs_final'] as $legsField => $legsLabel): ?>
                <div class="form-field">
                    <label for="<?= $legsField ?>"><?= $t($legsLabel) ?></label>
                    <select id="<?= $legsField ?>" name="<?= $legsField ?>" required<?= $invalidAttributes($legsField) ?>>
                        <?php foreach ($legsToWinOptions as $legs): ?>
                            <option value="<?= (int) $legs ?>"<?= $selected($legsField, (string) $legs) ?>><?= (int) $legs ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError($legsField) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <fieldset>
        <legend><?= $t('organizer.section.schedule') ?></legend>

        <div class="form-grid form-grid--2">
            <div class="form-field">
                <label for="starts_at"><?= $t('organizer.starts_at') ?></label>
                <input type="datetime-local" id="starts_at" name="starts_at" required
                       <?= $isEdit ? '' : 'data-future="validation.tournament.starts_at_past"' ?>
                       value="<?= htmlspecialchars($old['starts_at']) ?>"<?= $invalidAttributes('starts_at') ?>>
                <?= $fieldError('starts_at') ?>
            </div>

            <div class="form-field">
                <label for="registration_deadline"><?= $t('organizer.deadline') ?></label>
                <input type="datetime-local" id="registration_deadline" name="registration_deadline" required
                       <?= $isEdit ? '' : 'data-future="validation.tournament.deadline_past"' ?>
                       data-not-after="starts_at" data-not-after-message="validation.tournament.deadline_after_start"
                       value="<?= htmlspecialchars($old['registration_deadline']) ?>"<?= $invalidAttributes('registration_deadline') ?>>
                <?= $fieldError('registration_deadline') ?>
            </div>
        </div>

        <div class="form-field">
            <label for="location"><?= $t('organizer.location') ?></label>
            <input type="text" id="location" name="location" required maxlength="<?= $locationMaxLength ?>"
                   placeholder="<?= $t('organizer.location_placeholder') ?>"
                   value="<?= htmlspecialchars($old['location']) ?>"<?= $invalidAttributes('location') ?>>
            <?= $fieldError('location') ?>
        </div>
    </fieldset>

    <div class="organizer-form__footer">
        <a href="<?= $isEdit ? '/tournaments/' . $editedTournament->id : '/tournaments' ?>" class="btn btn--secondary"><?= $t('organizer.cancel') ?></a>
        <button type="submit"><?= $isEdit ? $t('organizer.save_changes') : $t('organizer.submit') ?></button>
    </div>
</form>
