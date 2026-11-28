<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('CLI_SCRIPT', true);
require '/var/www/html/moodle/config.php';
require_once $CFG->dirroot . '/blocks/myprogress/herbology-question-overrides.php';
$id = 'CF-0005';
$en = [
 'prompt' => 'In Gui Zhi Tang (Cinnamon Twig Decoction), which pair harmonizes nutritive Qi (Ying) and defensive Qi (Wei) by combining exterior release with preservation of Yin?',
 'options' => [
  ['label'=>'A','text'=>'Gui Zhi and Bai Shao'],
  ['label'=>'B','text'=>'Sheng Jiang and Da Zao'],
  ['label'=>'C','text'=>'Gui Zhi and Sheng Jiang'],
  ['label'=>'D','text'=>'Bai Shao and Da Zao'],
 ],
 'correctLabel' => 'A',
 'explanation' => 'A is correct: Gui Zhi and Bai Shao are the principal pair that harmonizes Ying and Wei in Gui Zhi Tang. Gui Zhi releases the exterior and acts on the defensive aspect, while Bai Shao preserves Yin and contains the nutritive aspect. The decisive clue is the combination of exterior release with preservation of Yin. B: Sheng Jiang and Da Zao support harmonization of Ying and Wei and the middle, but are not the principal releasing-and-containing pair described. C: Gui Zhi and Sheng Jiang reinforce exterior release. D: Bai Shao and Da Zao favor nourishment of the nutritive aspect. Each distractor reflects a related supporting action, but A best matches both actions in the question.',
];
$es = [
 'prompt' => 'En Gui Zhi Tang (Decocción de Ramita de Canela), ¿qué pareja armoniza el Qi nutritivo (Ying) y el Qi defensivo (Wei), combinando la liberación del exterior con la preservación del Yin?',
 'options' => [
  ['label'=>'A','text'=>'Gui Zhi y Bai Shao'],
  ['label'=>'B','text'=>'Sheng Jiang y Da Zao'],
  ['label'=>'C','text'=>'Gui Zhi y Sheng Jiang'],
  ['label'=>'D','text'=>'Bai Shao y Da Zao'],
 ],
 'correctLabel' => 'A',
 'explanation' => 'La opción A es correcta: Gui Zhi y Bai Shao forman la pareja principal que armoniza Ying y Wei en Gui Zhi Tang. Gui Zhi libera el exterior y actúa sobre el aspecto defensivo, mientras que Bai Shao preserva el Yin y contiene el aspecto nutritivo. La pista decisiva es combinar la liberación del exterior con la preservación del Yin. B: Sheng Jiang y Da Zao apoyan la armonización de Ying y Wei y del centro, pero no son la pareja principal que libera y contiene descrita en el enunciado. C: Gui Zhi y Sheng Jiang refuerzan la liberación del exterior. D: Bai Shao y Da Zao favorecen la nutrición del aspecto nutritivo. Cada distractor representa una acción de apoyo relacionada, pero A reúne las dos acciones solicitadas.',
];
try {
 $backup = '';
 block_myprogress_herbology_override_update(function(array &$store) use ($id,$en,$es,&$backup): array {
  $record = $store['questions'][$id] ?? [];
  if (in_array($record['status'] ?? '', ['deleted','extra_guideline','study_archive','exclusion_candidate'],true)) { throw new RuntimeException('La pregunta está archivada o excluida; no se cambió nada.'); }
  $base = $record['draft'] ?? $record['approved'] ?? $record['original'] ?? null;
  if (!is_array($base)) {
   foreach ([$GLOBALS['CFG']->dataroot.'/board-domain-banks/herbology-domain-bank.json', $GLOBALS['CFG']->dirroot.'/blocks/menu/herbology-domain-candidates.json'] as $path) {
    if (!is_readable($path)) { continue; }
    $bank = json_decode((string)file_get_contents($path),true);
    foreach (($bank['domains'] ?? []) as $qs) { foreach ($qs as $q) {
     if (($q['questionId'] ?? '') === $id) { $base=$q; break 3; }
    }}
   }
  }
  if (!is_array($base) || stripos((string)($base['prompt'] ?? ''),'Gui Zhi Tang')===false) { throw new RuntimeException('No se encontró la pregunta original de Gui Zhi Tang; no se cambió nada.'); }
  $dir='/var/backups/acupuncturetests/cf0005-positive-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
  if (!mkdir($dir,0700,true)) { throw new RuntimeException('No se pudo crear el respaldo.'); }
  $backup=$dir.'/herbology-question-overrides.json';
  $bytes=file_get_contents(block_myprogress_herbology_override_path());
  if ($bytes===false || file_put_contents($backup,$bytes,LOCK_EX)===false) { throw new RuntimeException('No se pudo guardar el respaldo.'); }
  chmod($backup,0600);
  if (!$record) { $record=['questionId'=>$id,'domainId'=>$base['domainId'] ?? 'formula_differentiation','original'=>$base,'approved'=>null,'history'=>[]]; }
  // Preserve approved snapshots and source references; write the reviewed replacement as a draft.
  $draft=array_replace($base,$en);
  $draft['translations']['es']=array_replace($draft['translations']['es'] ?? [],$es);
  $record['draft']=$draft;
  $record['status']='draft';
  $record['revisionNumber']=(int)($record['revisionNumber'] ?? 0)+1;
  $record['savedAt']=gmdate(DATE_ATOM);
  $record['savedByName']='CF-0005 positive question correction';
  $record['reviewSummary']='Reformulated as a positive question; replaced all choices and added EN/ES rationale. Pending administrator publication.';
  $store['questions'][$id]=$record;
  return $store;
 });
 $verified=block_myprogress_herbology_override_load();
 $saved=$verified['questions'][$id]['draft'] ?? null;
 if (!is_array($saved) || ($saved['prompt'] ?? '')!==$en['prompt'] || ($saved['options'] ?? [])!==$en['options']
     || ($saved['explanation'] ?? '')!==$en['explanation'] || ($saved['translations']['es']['prompt'] ?? '')!==$es['prompt']) {
  throw new RuntimeException('La lectura posterior no coincide con la corrección. No se confirmó el guardado; conserva esta salida para revisar.');
 }
 $preview=block_myprogress_herbology_apply_revision($saved,$verified['questions'][$id],true);
 if (($preview['prompt'] ?? '')!==$en['prompt'] || ($preview['_editorialRevision']['status'] ?? '')!=='draft') {
  throw new RuntimeException('El borrador se guardó, pero la función de vista previa no lo selecciona.');
 }
 echo "VERIFICADO: borrador releído del almacén y seleccionado por la función de vista previa.\n";
 echo "OK: CF-0005 reformulada en positivo, opciones y feedback EN/ES completos.\n";
 echo "Guardada como borrador; no se publicaron cambios ni se modificaron exámenes.\nRESPALDO: $backup\n";
} catch (Throwable $e) { fwrite(STDERR,'ERROR: '.$e->getMessage()."\n"); exit(1); }
