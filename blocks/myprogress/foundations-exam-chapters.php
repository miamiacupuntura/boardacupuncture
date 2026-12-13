<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/** Chapters covered in the Foundations Study Guide, keyed by their Maciocia chapter number. */
function block_myprogress_foundations_exam_chapters(string $lang): array {
    $titles = [
        1 => ['Yin and Yang', 'Yin y Yang'],
        2 => ['The Five Elements', 'Los Cinco Elementos'],
        3 => ['The Vital Substances', 'Las sustancias vitales'],
        4 => ['Transformation of Qi', 'Transformación del Qi'],
        5 => ['Introduction to the Internal Organs', 'Introducción a los órganos internos'],
        6 => ['Functions of the Heart', 'Funciones del Corazón'],
        7 => ['Functions of the Liver', 'Funciones del Hígado'],
        8 => ['Functions of the Lung', 'Funciones del Pulmón'],
        9 => ['Functions of the Spleen', 'Funciones del Bazo'],
        10 => ['Functions of the Kidney', 'Funciones del Riñón'],
        11 => ['Functions of the Pericardium', 'Funciones del Pericardio'],
        12 => ['Yin Organ Interrelationships', 'Relaciones entre los órganos Yin'],
        13 => ['Functions of the Stomach', 'Funciones del Estómago'],
        14 => ['Functions of the Small Intestine', 'Funciones del Intestino Delgado'],
        15 => ['Functions of the Large Intestine', 'Funciones del Intestino Grueso'],
        16 => ['Functions of the Gall Bladder', 'Funciones de la Vesícula Biliar'],
        17 => ['Functions of the Bladder', 'Funciones de la Vejiga'],
        18 => ['Functions of the Triple Burner', 'Funciones del Triple Calentador'],
        19 => ['The Channels', 'Los canales'],
        20 => ['Internal Causes of Disease', 'Causas internas de enfermedad'],
        21 => ['External Causes of Disease', 'Causas externas de enfermedad'],
        22 => ['Miscellaneous Causes of Disease', 'Otras causas de enfermedad'],
        23 => ['Diagnosis by Observation', 'Diagnóstico por observación'],
        24 => ['Diagnosis by Interrogation', 'Diagnóstico por interrogatorio'],
        25 => ['Diagnosis by Palpation', 'Diagnóstico por palpación'],
        26 => ['Diagnosis by Hearing and Smelling', 'Diagnóstico por escucha y olfacción'],
        27 => ['Pathology of Full and Empty Conditions', 'Patología de plenitud e insuficiencia'],
        28 => ['Pathology of Yin–Yang Imbalance', 'Patología del desequilibrio de Yin y Yang'],
        29 => ['Pathology of the Qi Mechanism', 'Patología del mecanismo del Qi'],
        30 => ['Eight Principles', 'Ocho Principios'],
        31 => ['Qi, Blood and Body Fluids Patterns', 'Patrones de Qi, Sangre y Líquidos Corporales'],
        32 => ['Heart Patterns', 'Patrones de Corazón'],
        33 => ['Pericardium Patterns', 'Patrones de Pericardio'],
        34 => ['Liver Patterns', 'Patrones de Hígado'],
        35 => ['Lung Patterns', 'Patrones de Pulmón'],
        36 => ['Spleen Patterns', 'Patrones de Bazo'],
        37 => ['Kidney Patterns', 'Patrones de Riñón'],
        38 => ['Stomach Patterns', 'Patrones de Estómago'],
        39 => ['Small Intestine Patterns', 'Patrones de Intestino Delgado'],
        40 => ['Large Intestine Patterns', 'Patrones de Intestino Grueso'],
        41 => ['Gall Bladder Patterns', 'Patrones de Vesícula Biliar'],
        42 => ['Bladder Patterns', 'Patrones de Vejiga'],
        43 => ['Patterns by Pathogenic Factors', 'Patrones por factores patógenos'],
        44 => ['Six Stages Patterns', 'Patrones de las Seis Etapas'],
        45 => ['Four Levels Patterns', 'Patrones de los Cuatro Niveles'],
        46 => ['Triple Burner Patterns', 'Patrones del Triple Calentador'],
        47 => ['Twelve Channels Patterns', 'Patrones de los Doce Canales'],
        48 => ['Eight Extraordinary Vessels Patterns', 'Patrones de los Ocho Vasos Extraordinarios'],
        49 => ['Five Elements Patterns', 'Patrones de los Cinco Elementos'],
        69 => ['Principles of Treatment', 'Principios de tratamiento'],
    ];
    $result = [];
    foreach ($titles as $number => [$en, $es]) {
        $result["ch$number"] = $lang === 'es' ? "Cap. $number · $es" : "Ch. $number · $en";
    }
    return $result;
}

/** Classify the supplied items by their original question, preserving explicit editorial choices. */
function block_myprogress_foundations_question_chapter(array $question, array $candidates): string {
    return $question['chapter'] ?? $candidates[$question['questionId']]['chapter'] ?? 'unclassified';
}
