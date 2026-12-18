<?php
// This file is part of Moodle - http://moodle.org/.
defined('MOODLE_INTERNAL') || die();
?>
<div class="foundations-deck__questions">
    <?php foreach ($cards as [$prompt, $answer]): ?>
        <details class="foundations-library__group">
            <summary class="foundations-theory__toggle"><?php echo s($prompt); ?></summary>
            <div class="foundations-deck__answer"><p><?php echo s($answer); ?></p></div>
        </details>
    <?php endforeach; ?>
</div>
