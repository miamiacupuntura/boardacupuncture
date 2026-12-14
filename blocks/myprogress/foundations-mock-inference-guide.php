<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();
?>
<details class="fom-bank__filters">
    <summary><?php echo s($copy('How mock feedback is structured', 'Cómo se construye el feedback tipo mock')); ?></summary>
    <ol>
        <li><strong><?php echo s($copy('Inference step 1', 'Paso de inferencia 1')); ?></strong>
            <?php echo s($copy('Identify the decisive findings and explain what they imply.',
                'Identifica los hallazgos decisivos y explica qué indican.')); ?></li>
        <li><strong><?php echo s($copy('Inference step 2', 'Paso de inferencia 2')); ?></strong>
            <?php echo s($copy('Apply that interpretation to the question and explain what separates the best answer from the closest alternative.',
                'Aplica esa interpretación a la pregunta y explica qué distingue la mejor respuesta de la alternativa más cercana.')); ?></li>
        <li><strong><?php echo s($copy('Options A–D', 'Opciones A–D')); ?></strong>
            <?php echo s($copy('Give a specific reason for each option using a finding from the scenario or a clue that is missing.',
                'Da una razón concreta para cada opción usando un hallazgo del caso o un dato que falta.')); ?></li>
    </ol>
    <p><?php echo s($copy(
        'Example: Ten bathroom visits establish frequency. Since the amount passed is still unknown, ask about the volume of each void before concluding that daily output increased.',
        'Ejemplo: Diez visitas al baño establecen la frecuencia. Como aún se desconoce la cantidad de orina, pregunta por el volumen de cada micción antes de concluir que aumentó el total diario.'
    )); ?></p>
</details>
