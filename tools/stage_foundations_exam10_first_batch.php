<?php
/** Stage an Exam 10 review batch from reserve and reviewed bilingual material. */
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
    $second = ($argv[1] ?? '') === 'segunda';
    $batchfield = $second ? 'exam10SecondBatch' : 'exam10FirstBatch';
    $batchname = $second ? 'second' : 'first';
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
    if ($second) {
        $key = $argv[2] ?? '';
        if (!preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            throw new InvalidArgumentException('Falta la clave de la segunda tanda.');
        }
        $payload = base64_decode(<<<'PAYLOAD'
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
DEHVzWpM3esvpfqeN22MP3VZYbAQ
PAYLOAD, true);
        $material = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', hex2bin($key), OPENSSL_RAW_DATA,
            substr($payload, 0, 12), substr($payload, 12, 16), 'Foundations Exam 10 second batch');
        if ($material === false) {
            throw new InvalidArgumentException('La clave de la segunda tanda no coincide.');
        }
    }
    $chapters = ['listening' => 'ch26', 'inquiry' => 'ch24', 'palpation' => 'ch25'];
    foreach (explode("\n\n", trim($material)) as $entry) {
        $lines = explode("\n", $entry);
        [$method, $key, $title] = explode('|', $lines[0]);
        $domain = isset($chapters[$method]) ? 'assessment' : $method;
        $draft = [
            'questionId' => 'FOM-' . substr(hash('sha256', "Exam 10 $batchname batch: $title"), 0, 24),
            'topic' => $title, 'domain' => $domain, 'source' => 'Original bilingual Foundations draft · Exam 10',
            'correctLabel' => $key, 'status' => 'draft',
        ] + match ($domain) {
            'assessment' => ['category' => 'diagnostics', 'assessmentMethod' => $method, 'chapter' => $chapters[$method]],
            'differentiation' => ['category' => 'differentiation'],
            'planning' => ['category' => 'strategies', 'outlineArea' => 'principles'],
        };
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
        $limits = $second ? ['inquiry' => 4, 'palpation' => 3, 'differentiation' => 2, 'planning' => 1]
            : ['listening' => 3, 'inquiry' => 5, 'palpation' => 2];
        $labels = [
            'listening' => 'Auscultación y olfacción', 'inquiry' => 'Interrogatorio', 'palpation' => 'Palpación',
            'differentiation' => 'Diferenciación de patrones', 'planning' => 'Planificación del tratamiento',
        ];
        $added = 0;
        $fromreserve = 0;
        $fromlater = 0;
        foreach ($limits as $method => $limit) {
            $existing = count(array_filter($saved, static fn(array $question): bool =>
                ($question[$batchfield] ?? '') === $method));
            $first = $existing;
            $focus = isset($chapters[$method]) ? "method:$method" : "domain:$method";
            for (; $existing < $limit; $existing++) {
                [, , , $remaining, $pool] = block_myprogress_foundations_later_shortlist(
                    $directory, $exam, $saved, $candidates, $topics, $areas, $focus
                );
                if (($remaining[$method] ?? 0) < 1) {
                    break;
                }
                $chosen = null;
                $rows = $pool[$method] ?? [];
                if ($second) {
                    // Keep the bank's ranking within each source type, with numbered reserves first.
                    $rows = array_merge(
                        array_filter($rows, static fn(array $row): bool => $row['exam'] > $exam),
                        array_filter($rows, static fn(array $row): bool => $row['exam'] === 0)
                    );
                }
                foreach ($rows as $row) {
                    $source = $row['question'];
                    if (($source['category'] ?? '') === 'billingcoding') {
                        continue;
                    }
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
                            'questionId' => $id, 'status' => 'draft',
                            'copiedFromExam' => $row['exam'],
                            'copiedFromQuestionId' => $source['copiedFromQuestionId'] ?? $source['questionId'],
                        ] + (isset($chapters[$method]) ? ['assessmentMethod' => $method] : [])
                          + array_intersect_key($source, array_flip(['chapter', 'outlineArea', 'domain', 'category', 'topic', 'source',
                            'caseId', 'caseContext']));
                        foreach (['quizSourceId', 'quizFingerprint'] as $field) {
                            $alias = 'copiedFrom' . ucfirst($field);
                            if (isset($source[$field]) || isset($source[$alias])) {
                                $chosen[$alias] = $source[$field] ?? $source[$alias];
                            }
                        }
                    }
                    $fromreserve++;
                    $fromlater += (int)($row['exam'] > $exam);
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
                $chosen[$batchfield] = $method;
                $chosen['updated'] = time();
                unset($chosen['reservedExam']);
                block_myprogress_foundations_write_draft($directory, $id, $chosen, $revisions[$id] ?? '');
                $saved[$id] = $chosen;
                $added++;
            }
            $loaded = $existing - $first;
            $noun = $loaded === 1 ? 'borrador nuevo' : 'borradores nuevos';
            echo "{$labels[$method]}: $loaded $noun.\n";
        }
        echo "Examen 10: $added borradores nuevos ($fromreserve de reserva, $fromlater de exámenes 11 en adelante).\n";
        echo rtrim($CFG->wwwroot, '/') .
            "/blocks/myprogress/admin-foundations-question-bank.php?lang=es&exam=10&statusfilter=examdraft#foundations-saved-drafts\n";
    } finally {
        $lock->release();
    }
} catch (Throwable $failure) {
    file_put_contents('php://stderr', 'Examen 10 · ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
