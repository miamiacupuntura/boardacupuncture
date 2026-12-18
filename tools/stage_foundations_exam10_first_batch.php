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
    [$batchname, $batchfield, $limits] = match ($argv[1] ?? '') {
        '' => ['first', 'exam10FirstBatch', ['listening' => 3, 'inquiry' => 5, 'palpation' => 2]],
        'segunda' => ['second', 'exam10SecondBatch', ['inquiry' => 4, 'palpation' => 3, 'differentiation' => 2, 'planning' => 1]],
        'tercera' => ['third', 'exam10ThirdBatch', ['inquiry' => 2, 'planning' => 8]],
        'cuarta' => ['fourth', 'exam10FourthBatch', ['planning' => 10]],
        default => throw new InvalidArgumentException('Tanda del Examen 10 no reconocida.'),
    };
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
    if ($batchname !== 'first') {
        $key = $argv[2] ?? '';
        if (!preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            throw new InvalidArgumentException('Falta la clave de la tanda.');
        }
        $encoded = match ($batchname) {
            'second' => <<<'PAYLOAD'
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
DEHVzWpM3esvpfqeN22MP3VZYbAQ
PAYLOAD,
            'third' => <<<'PAYLOAD'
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
PAYLOAD,
            'fourth' => <<<'PAYLOAD'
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
hMesBhINqA==
PAYLOAD,
        };
        $payload = base64_decode($encoded, true);
        $material = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', hex2bin($key), OPENSSL_RAW_DATA,
            substr($payload, 0, 12), substr($payload, 12, 16), "Foundations Exam 10 $batchname batch");
        if ($material === false) {
            throw new InvalidArgumentException('La clave de la tanda no coincide.');
        }
    }
    $chapters = ['listening' => 'ch26', 'inquiry' => 'ch24', 'palpation' => 'ch25'];
    foreach (explode("\n\n", trim($material)) as $entry) {
        $lines = explode("\n", $entry);
        [$method, $key, $title, $area, $category] = array_pad(explode('|', $lines[0]), 5, null);
        $domain = isset($chapters[$method]) ? 'assessment' : $method;
        $draft = [
            'questionId' => 'FOM-' . substr(hash('sha256', "Exam 10 $batchname batch: $title"), 0, 24),
            'topic' => $title, 'domain' => $domain, 'source' => 'Original bilingual Foundations draft · Exam 10',
            'correctLabel' => $key, 'status' => 'draft',
        ] + match ($domain) {
            'assessment' => ['category' => 'diagnostics', 'assessmentMethod' => $method, 'chapter' => $chapters[$method]],
            'differentiation' => ['category' => 'differentiation'],
            'planning' => ['category' => $category ?? 'strategies', 'outlineArea' => $area ?? 'principles'],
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
                if ($batchname !== 'first') {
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
