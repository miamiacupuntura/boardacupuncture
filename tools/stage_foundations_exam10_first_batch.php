<?php
/** Stage the first Exam 10 assessment batch from reserve and reviewed bilingual material. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

try {
    $root = getcwd();
    require "$root/config.php";
    require_once "$root/blocks/myprogress/foundations-question-drafts.php";
    require_once "$root/blocks/myprogress/foundations-clinical-lib.php";

    $directory = "$CFG->dataroot/foundations-question-drafts";
    $exam = 10;
    $candidates = [];
    $catalogue = json_decode(require "$root/blocks/myprogress/foundations-exam-candidates.php", true, 32, JSON_THROW_ON_ERROR);
    foreach (block_myprogress_foundations_clinical_catalogue($directory) as $case) {
        array_push($catalogue, ...array_values($case['questions']));
    }
    foreach ($catalogue as $item) {
        $draft = block_myprogress_foundations_import_draft($item);
        $candidates[$draft['questionId']] = $draft;
    }
    $originals = [];
    $material = <<<'QUESTIONS'
listening|B|Distinguish vocal effort from hoarseness
During an interview, a patient's voice fades by the end of each sentence, although the tone stays clear. Which observation should the examiner record under listening?
Hoarseness from an altered vocal tone|Weak voice with declining projection|Breathlessness confirmed by the radial pulse|A reluctance to speak established by the interview
The tone stays clear while the strength of the voice falls.|Listening distinguishes reduced projection from a change in vocal quality.
Hoarseness concerns tone quality.|Declining projection is directly audible.|A radial pulse does not establish what was heard.|The patient continued speaking, so reluctance was not demonstrated.
Durante la entrevista, la voz de un paciente pierde intensidad al final de cada frase, aunque el tono permanece claro. ¿Qué debe registrar el examinador en auscultación?
Ronquera por alteración del tono vocal|Voz débil con pérdida de proyección|Disnea confirmada mediante el pulso radial|Poca disposición a hablar establecida en la entrevista
El tono se mantiene claro mientras disminuye la fuerza de la voz.|La auscultación distingue la disminución de la proyección de un cambio en la calidad vocal.
La ronquera se refiere a la calidad del tono.|La pérdida de proyección se oye directamente.|El pulso radial no establece qué sonido se oyó.|El paciente siguió hablando, de modo que no se demostró reticencia.

listening|D|Use the sound of retching when classifying a finding
A patient reports nausea. During the visit, the examiner hears repeated retching and observes that no material comes up. Which finding belongs specifically under listening?
The patient's description of nausea|The absence of expelled material|The position of the patient's hands|The repeated sound of retching
Nausea is reported, and the absence of expelled material is observed.|The sound of retching is acquired by listening, even though the same episode supplies other kinds of findings.
Nausea is obtained by inquiry.|The absence of material is a visual observation.|Hand position is seen.|The repeated sound is the directly audible finding.
Un paciente refiere náuseas. Durante la consulta, el examinador oye arcadas repetidas y observa que no se expulsa contenido. ¿Qué hallazgo se registra específicamente en auscultación?
La descripción de las náuseas|La ausencia de contenido expulsado|La posición de las manos del paciente|El sonido repetido de las arcadas
Las náuseas son referidas, mientras que la falta de contenido expulsado es observada.|El sonido de las arcadas se obtiene por auscultación, aunque el mismo episodio aporte otros tipos de datos.
Las náuseas se obtienen por interrogatorio.|La falta de contenido es una observación visual.|La posición de las manos se observa visualmente.|El ruido repetido es el hallazgo que se oye directamente.

listening|A|Verify the source of an odor before interpretation
An unusual odor is noticed only when a specimen container is opened and is absent during ordinary conversation. What should a Foundations student establish before using the odor in traditional pattern differentiation?
Whether the odor can be attributed to the specimen rather than to the patient's breath or the container|Whether the odor matches the patient's pulse depth|Whether the odor is strong enough to assign a Heat pattern on its own|Whether the patient remembers having the same odor as a child
The setting suggests a specimen source, but the container itself could contribute.|Identifying the source comes before interpreting the odor within the traditional assessment.
It tests where the odor comes from before it is interpreted.|Pulse depth does not locate the source of the smell.|Intensity alone does not identify either the source or the pattern.|A distant recollection does not resolve the immediate source.
Se percibe un olor inusual solo al abrir un recipiente de muestra. El olor está ausente durante la conversación. ¿Qué debe establecer un estudiante de Foundations antes de usar ese dato para diferenciar patrones?
Si el olor se puede atribuir a la muestra en lugar del aliento del paciente o del propio recipiente|Si el olor coincide con la profundidad del pulso|Si el olor es lo bastante intenso para asignar por sí solo un patrón de Calor|Si el paciente recuerda haber tenido el mismo olor en la infancia
El contexto apunta a la muestra, aunque el propio recipiente podría contribuir al olor.|Conviene identificar el origen antes de interpretar el olor dentro de la evaluación tradicional.
Comprueba de dónde procede el olor antes de interpretarlo.|La profundidad del pulso no localiza el origen del olor.|La intensidad por sí sola no identifica el origen ni el patrón.|Un recuerdo lejano no resuelve cuál es la fuente inmediata.

inquiry|C|Distinguish true thirst from oral dryness
A patient describes a dry mouth but has not said whether they feel thirsty. Which follow-up best distinguishes the sensation of dryness from a desire to drink and characterizes that desire?
Does the dryness mainly affect your lips or your tongue?|Do you take a glass of water with your morning medicine?|When your mouth feels dry, do you want to drink, and how much do you drink at a time?|Does anyone else at home notice that you drink often?
A dry mouth and a desire to drink can occur independently.|Asking about both desire and quantity clarifies the thirst finding for traditional differentiation.
The location describes dryness alone.|A routine glass may be unrelated to thirst.|It establishes whether thirst occurs and how the patient drinks when it does.|Another person's impression cannot establish the patient's desire to drink.
Un paciente refiere boca seca, pero todavía no ha dicho si tiene sed. ¿Qué pregunta distingue mejor la sequedad del deseo de beber y caracteriza ese deseo?
¿La sequedad afecta sobre todo los labios o la lengua?|¿Toma un vaso de agua con su medicamento de la mañana?|Cuando siente la boca seca, ¿tiene ganas de beber y cuánto bebe de una vez?|¿Alguien en casa nota que bebe con frecuencia?
La sensación de boca seca y el deseo de beber pueden presentarse de forma independiente.|Preguntar por el deseo y la cantidad aclara el hallazgo de sed para la diferenciación tradicional.
La ubicación describe únicamente la sequedad.|Un vaso tomado por rutina puede no guardar relación con la sed.|Establece si hay sed y cómo bebe el paciente cuando la siente.|La impresión de otra persona no establece si el paciente desea beber.

inquiry|A|Characterize sweating in relation to sleep
A patient says that their clothes are sometimes damp in the evening. Which question best distinguishes sweating during sleep from sweating that starts while awake?
Does it begin before you fall asleep or while you are asleep, and is it still present after you wake?|Do the damp clothes feel warm or cool when you remove them?|Which fabric do you usually wear in the evening?|Have you always preferred a cool bedroom?
Evening describes a time of day without establishing whether the patient is asleep.|Anchoring onset and resolution to sleep and waking identifies the timing needed for the traditional history.
It establishes both onset and resolution in relation to sleep.|Clothing temperature does not establish whether the episode began during sleep.|Fabric may affect comfort but does not establish onset.|Room preference describes the environment, rather than when the sweating began.
Un paciente dice que a veces tiene la ropa húmeda por la noche. ¿Qué pregunta distingue mejor el sudor durante el sueño del que comienza mientras está despierto?
¿Empieza antes de quedarse dormido o durante el sueño, y continúa después de despertarse?|¿La ropa húmeda se siente caliente o fría al quitársela?|¿Qué tipo de tela suele llevar por la noche?|¿Siempre ha preferido un dormitorio fresco?
La noche indica una hora del día sin establecer si el paciente estaba dormido.|Relacionar el inicio y el final con el sueño y el despertar aclara la cronología para la historia tradicional.
Establece el inicio y la resolución en relación con el sueño.|La temperatura de la ropa no establece si empezó mientras dormía.|La tela puede afectar la comodidad, pero no establece el inicio.|La preferencia ambiental no indica cuándo comenzó el sudor.

inquiry|D|Clarify the meaning of frequent urination
A patient says, “I urinate often.” Which follow-up best distinguishes frequent small voids from an increase in the total amount of urine?
How much time passes between your evening meal and bedtime?|Do you have easier access to a restroom at home or at work?|What color is the urine first thing in the morning?|How often do you void, and is the amount usually small or large each time?
Frequency describes how often the patient voids, not how much urine is passed.|Combining frequency with the amount per void clarifies whether urine volume is likely increased.
Meal timing does not establish voided volume.|Restroom access does not characterize the amount passed.|Color adds information but does not distinguish frequency from volume.|It elicits both variables that the original statement left ambiguous.
Un paciente dice: «Orino con frecuencia». ¿Qué pregunta distingue mejor las micciones frecuentes y escasas de un aumento de la cantidad total de orina?
¿Cuánto tiempo pasa entre la cena y la hora de acostarse?|¿Tiene acceso más fácil al baño en casa o en el trabajo?|¿De qué color es la orina al levantarse?|¿Con qué frecuencia orina y la cantidad suele ser pequeña o grande cada vez?
La frecuencia indica cuántas veces orina el paciente, sin indicar la cantidad.|Combinar la frecuencia con la cantidad por micción aclara si probablemente aumentó el volumen de orina.
El horario de la cena no establece el volumen de orina.|El acceso a un baño no caracteriza la cantidad eliminada.|El color aporta información, pero no distingue la frecuencia del volumen.|Obtiene las dos variables que quedaron ambiguas en el relato inicial.

inquiry|B|Relate epigastric discomfort to eating
A patient says that epigastric discomfort happens “around meals.” Which question would most directly clarify the traditional distinction between discomfort eased by food and discomfort provoked by food?
Which meal of the day usually takes the longest?|What is the discomfort like before eating, and how does it change after you eat?|Do other members of your household eat at similar times?|Which utensils do you normally use for your meals?
“Around meals” does not identify whether eating relieves or provokes the discomfort.|Comparing symptom intensity before and after eating establishes the direction of change.
Meal duration does not establish the symptom response.|The before-and-after comparison answers the clinical distinction.|The household schedule does not describe this person's response.|Utensil choice does not clarify the timing of discomfort.
Un paciente dice que el malestar epigástrico aparece «cerca de las comidas». ¿Qué pregunta aclara más directamente si comer alivia o provoca el malestar?
¿Cuál comida del día suele durar más?|¿Cómo se siente el malestar antes de comer y cómo cambia después de comer?|¿Las demás personas de su hogar comen a horas similares?|¿Qué utensilios usa normalmente para comer?
«Cerca de las comidas» no aclara si comer alivia o provoca el malestar.|Comparar la intensidad antes y después de comer establece la dirección del cambio.
La duración de la comida no establece la respuesta del síntoma.|La comparación antes y después responde a la distinción clínica.|El horario familiar no describe la respuesta de este paciente.|La elección de utensilios no aclara cuándo aparece el malestar.

inquiry|C|Separate stool consistency from ease of evacuation
A patient reports one soft bowel movement every morning but says it is difficult to pass. Which follow-up best characterizes the complaint for a traditional assessment?
Does the bathroom feel colder in the morning than at night?|How many minutes after breakfast do you usually go?|Do you strain, or do you feel incomplete evacuation even though the stool is soft?|Which foods do you eat only on weekends?
A daily soft stool does not describe the effort required to pass it.|Asking about straining and incomplete evacuation clarifies the actual difficulty.
Room temperature does not clarify the mechanics of evacuation.|The time relative to breakfast does not characterize the difficulty.|It distinguishes difficulty passing the stool from hard stool or low frequency.|A weekend food list does not describe the reported sensation.
Un paciente evacúa heces blandas una vez cada mañana, pero refiere dificultad al hacerlo. ¿Qué pregunta caracteriza mejor la queja para la evaluación tradicional?
¿El baño se siente más frío en la mañana que en la noche?|¿Cuántos minutos después del desayuno suele evacuar?|¿Tiene que pujar o queda con sensación de evacuación incompleta aunque las heces sean blandas?|¿Qué alimentos come solo los fines de semana?
Evacuar heces blandas cada día no describe el esfuerzo necesario para expulsarlas.|Preguntar por el pujo y la evacuación incompleta aclara cuál es la dificultad.
La temperatura del lugar no aclara cómo es la evacuación.|El tiempo desde el desayuno no caracteriza la dificultad.|Distingue la dificultad para evacuar de las heces duras o la baja frecuencia.|Una lista de comidas del fin de semana no describe la sensación referida.

palpation|A|Compare local skin temperature without pressure bias
During channel palpation, one forearm segment feels warmer than the corresponding segment on the other side. Before interpreting the difference, how should the examiner check it?
Recheck both sites using the same contact surface, light pressure, and comparable exposure|Press firmly on the warmer side and lightly on the opposite side|Rub each site until it feels warm, then compare|Compare only with the radial pulse on the warmer side
Different pressure or exposure can affect the temperature perceived at the skin.|Comparable bilateral contact makes the local temperature finding easier to verify.
It controls the main differences between the two contacts.|Unequal pressure makes the comparison less reliable.|Rubbing changes the local temperature being measured.|Pulse palpation addresses another finding and does not repeat the bilateral comparison.
Al palpar un canal, un segmento del antebrazo se siente más caliente que el segmento correspondiente del lado opuesto. ¿Cómo debe comprobarse la diferencia antes de interpretarla?
Repetir el contacto en ambos sitios con la misma superficie de la mano, presión ligera y exposición similar|Presionar con fuerza el lado más caliente y ligeramente el lado opuesto|Frotar ambos sitios hasta que estén calientes y luego compararlos|Comparar solo con el pulso radial del lado más caliente
La presión y la exposición pueden afectar la temperatura percibida en la piel.|El contacto bilateral comparable facilita comprobar la diferencia local.
Controla las diferencias principales entre los dos contactos.|La presión desigual reduce la fiabilidad de la comparación.|Frotar cambia la temperatura local que se quiere evaluar.|El pulso aporta otro hallazgo y no repite la comparación bilateral.

palpation|D|Document pressure response without conflating it with firmness
During gentle abdominal palpation in a stable teaching case, the examiner feels firmness, and the patient says pressure makes the discomfort worse. What is the most precise record?
The area is soft because the examiner used gentle pressure|The discomfort improved because the examiner could palpate the area|The area is firm, so deeper pressure is needed before recording any response|The area feels firm, and the patient reports that pressure aggravates the discomfort
Firmness is a tactile finding, whereas aggravation describes the patient's response to pressure.|Both contribute to traditional palpation and should be documented separately.
The force used by the examiner does not define the tissue texture.|Being able to palpate an area does not establish relief.|The response is already known, and stronger pressure is not needed to document it.|It records the tissue finding and the response without conflating them.
En un caso didáctico estable, durante la palpación abdominal suave, el examinador percibe firmeza y el paciente dice que la presión aumenta la molestia. ¿Cuál es el registro más preciso?
La zona es blanda porque el examinador aplicó poca presión|La molestia mejoró porque el examinador pudo palpar la zona|La zona es firme, por lo que se necesita más presión antes de registrar cualquier respuesta|La zona se siente firme y el paciente refiere que la presión agrava la molestia
La firmeza es un hallazgo táctil, mientras que el agravamiento describe la respuesta del paciente a la presión.|Ambos datos contribuyen a la palpación tradicional y se deben registrar por separado.
La fuerza aplicada por el examinador no define la textura del tejido.|Poder palpar la zona no demuestra alivio.|La respuesta ya se conoce y no hace falta presionar más para registrarla.|Registra el hallazgo táctil y la respuesta sin confundirlos.
QUESTIONS;
    $chapters = ['listening' => 'ch26', 'inquiry' => 'ch24', 'palpation' => 'ch25'];
    foreach (explode("\n\n", trim($material)) as $entry) {
        $lines = explode("\n", $entry);
        [$method, $key, $title] = explode('|', $lines[0]);
        $draft = [
            'questionId' => 'FOM-' . substr(hash('sha256', "Exam 10 first batch: $title"), 0, 24),
            'topic' => $title, 'domain' => 'assessment', 'assessmentMethod' => $method, 'chapter' => $chapters[$method],
            'category' => 'diagnostics', 'source' => 'Original bilingual Foundations draft · Exam 10',
            'correctLabel' => $key, 'status' => 'draft',
        ];
        foreach (['en' => 1, 'es' => 5] as $language => $offset) {
            [$firststep, $secondstep] = explode('|', $lines[$offset + 2]);
            $draft[$language] = [
                'prompt' => $lines[$offset],
                'options' => array_combine(str_split('ABCD'), explode('|', $lines[$offset + 1])),
                'inference' => $firststep,
                'inference2' => $secondstep,
                'reasons' => array_combine(str_split('ABCD'), explode('|', $lines[$offset + 3])),
            ];
        }
        block_myprogress_foundations_require_mock_feedback(block_myprogress_foundations_validate_draft($draft));
        $originals[$draft['questionId']] = $draft;
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Intenta de nuevo.');
    }
    try {
        if (is_file("$directory/exam-$exam.json")) {
            echo "Examen 10 ya publicado.\n";
            exit;
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        $topics = block_myprogress_foundations_exam_topics();
        $areas = block_myprogress_foundations_outline_areas('en');
        $limits = ['listening' => 3, 'inquiry' => 5, 'palpation' => 2];
        $labels = ['listening' => 'Auscultación y olfacción', 'inquiry' => 'Interrogatorio', 'palpation' => 'Palpación'];
        $added = 0;
        $fromreserve = 0;
        foreach ($limits as $method => $limit) {
            $existing = count(array_filter($saved, static fn(array $question): bool =>
                ($question['exam10FirstBatch'] ?? '') === $method));
            $first = $existing;
            $focus = "method:$method";
            for (; $existing < $limit; $existing++) {
                [, , , $remaining, $pool] = block_myprogress_foundations_later_shortlist(
                    $directory, $exam, $saved, $candidates, $topics, $areas, $focus
                );
                if (($remaining[$method] ?? 0) < 1) {
                    break;
                }
                $chosen = null;
                foreach ($pool[$method] ?? [] as $row) {
                    $source = $row['question'];
                    if ($method === 'palpation' && (in_array($source['category'], ['pulsesemiology', 'pulsefindings'], true)
                            || preg_match('/\b(pulse|pulso)\b/iu', $source['en']['prompt'] ?? ''))) {
                        continue;
                    }
                    try {
                        block_myprogress_foundations_require_mock_feedback($row['content']);
                    } catch (InvalidArgumentException $invalid) {
                        continue;
                    }
                    $id = block_myprogress_foundations_later_draft_id($exam, $source['questionId']);
                    if ($row['exam'] === 0) {
                        $chosen = $source;
                    } else {
                        $chosen = $row['content'] + [
                            'questionId' => $id, 'status' => 'draft', 'assessmentMethod' => $method,
                            'copiedFromExam' => $row['exam'],
                            'copiedFromQuestionId' => $source['copiedFromQuestionId'] ?? $source['questionId'],
                        ] + array_intersect_key($source, array_flip(['chapter', 'outlineArea', 'domain', 'category', 'topic', 'source',
                            'caseId', 'caseContext']));
                        foreach (['quizSourceId', 'quizFingerprint'] as $field) {
                            $alias = 'copiedFrom' . ucfirst($field);
                            if (isset($source[$field]) || isset($source[$alias])) {
                                $chosen[$alias] = $source[$field] ?? $source[$alias];
                            }
                        }
                    }
                    $fromreserve++;
                    break;
                }
                if ($chosen === null) {
                    $available = array_diff_key($originals, $saved);
                    [, , $shortlist] = block_myprogress_foundations_later_shortlist(
                        $directory, $exam, $saved, $candidates, $topics, $areas, $focus, $available
                    );
                    $chosen = $shortlist[$method][0]['question'] ?? null;
                }
                if ($chosen === null) {
                    break;
                }
                $id = $chosen['questionId'];
                $chosen['reviewExam'] = $exam;
                $chosen['exam10FirstBatch'] = $method;
                $chosen['updated'] = time();
                unset($chosen['reservedExam']);
                block_myprogress_foundations_write_draft($directory, $id, $chosen, $revisions[$id] ?? '');
                $saved[$id] = $chosen;
                $added++;
            }
            echo "{$labels[$method]}: " . ($existing - $first) . " borradores nuevos.\n";
        }
        echo "Examen 10: $added borradores nuevos ($fromreserve de reserva).\n";
        echo rtrim($CFG->wwwroot, '/') .
            "/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=10&statusfilter=examdraft#foundations-saved-drafts\n";
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    file_put_contents('php://stderr', 'Examen 10 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
