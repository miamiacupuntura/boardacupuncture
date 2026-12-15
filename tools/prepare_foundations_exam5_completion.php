<?php
// This file is part of Moodle - http://moodle.org/.

/** Load the Exam 5 completion batch into Moodle's private draft store. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$revisiononly = in_array('--revise-inquiry', $argv, true);
$arguments = array_values(array_diff(array_slice($argv, 1), ['--revise-inquiry']));
$moodleroot = $arguments[0] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

$examnumber = 5;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$bank = <<<'QUESTIONS'
itch-topical-exposure|inquiry|C|Inquiry: distinguish nocturnal Deficiency Heat from daytime Qi weakness
A patient reports recurrent sweating but has not described when it occurs. You are comparing Lung Qi deficiency with Yin deficiency and Empty Heat. Which question best distinguishes these interpretations?|Does the sweat moisten mainly the forehead or mainly the trunk?|How long does the sweat take to dry after you wipe it away?|Does it occur during daytime activity or while asleep, and do you feel heat in your palms and soles at night?|How many days a week do you notice sweating?|The complaint of sweating alone fits several traditional patterns. Timing and accompanying sensations help distinguish them.|Daytime spontaneous sweating aggravated by exertion can support Qi deficiency. Night sweating with heat in the palms and soles supports Yin deficiency with Empty Heat.|Distribution can add information, but it distinguishes these two patterns less directly than timing and heat sensations.|Drying time does not address the pattern differences raised in the question.|This gathers both the timing of sweating and a characteristic Heat symptom without assuming either is present.|Frequency measures how often symptoms occur. It does not distinguish the daytime and nocturnal groups.
Un paciente refiere sudoración recurrente sin describir cuándo aparece. Estás comparando deficiencia de Qi de Pulmón con deficiencia de Yin y Calor por Deficiencia. ¿Qué pregunta distingue mejor estas interpretaciones?|¿El sudor humedece sobre todo la frente o el tronco?|¿Cuánto tarda en secarse el sudor después de limpiarlo?|¿Suda con la actividad durante el día o mientras duerme? ¿Siente calor en las palmas y las plantas por la noche?|¿Cuántos días a la semana nota sudoración?|La sudoración aislada puede aparecer en varios patrones tradicionales. El horario y las sensaciones acompañantes ayudan a distinguirlos.|El sudor espontáneo diurno que aumenta con el esfuerzo puede apoyar deficiencia de Qi. El sudor nocturno con calor en palmas y plantas orienta hacia deficiencia de Yin con Calor por Deficiencia.|La distribución aporta información, pero distingue menos directamente estos patrones que el horario y la sensación de calor.|El tiempo de secado no aclara las diferencias entre los patrones planteados.|Obtiene el horario de la sudoración y un signo característico de Calor sin dar ninguno por presente.|La frecuencia indica cuántas veces aparece el problema. No distingue los hallazgos diurnos y nocturnos.

urgency-without-volume|inquiry|A|Inquiry: ask about thirst and actual drinking in a Damp-Heat assessment
A patient with heaviness in the limbs and a sticky taste reports a dry mouth. To assess whether the dryness accompanies Damp-Heat or points toward pronounced Heat consuming fluids, which follow-up is most informative?|How thirsty do you feel, and how much do you actually want to drink when your mouth feels dry?|Does the sticky taste seem stronger on the left or right side of your mouth?|Do you notice the dry mouth before or after talking for a long time?|Does the heaviness affect the arms and legs equally?|A dry mouth is a reported sensation. Thirst and the desire to take in fluids still need to be established.|With Dampness, dryness or thirst can coexist with little desire to drink. Strong thirst with a desire for larger amounts supports more pronounced Heat consuming fluids.|The question distinguishes the sensation of dryness from actual desire for fluids, which is the pertinent pattern distinction.|The side of the taste sensation does little to differentiate the two proposed explanations.|Talking might contribute to dryness. This question does not establish thirst or drinking behavior.|The distribution of heaviness describes a separate symptom without clarifying the dryness and thirst relationship.
Un paciente con pesadez en las extremidades y sabor pegajoso refiere boca seca. Para valorar si la sequedad acompaña a Humedad-Calor o apunta a Calor intenso que consume los líquidos, ¿qué repregunta aporta más información?|¿Cuánta sed siente y cuánto desea beber realmente cuando tiene la boca seca?|¿Siente el sabor pegajoso más del lado izquierdo o del derecho de la boca?|¿Nota la boca seca antes o después de hablar mucho tiempo?|¿La pesadez afecta por igual a los brazos y las piernas?|La boca seca es una sensación referida. Aún falta establecer la intensidad de la sed y el deseo de beber.|Con Humedad, puede haber sequedad o sed con poco deseo de beber. La sed intensa con deseo de tomar cantidades mayores apoya un Calor más intenso que consume líquidos.|Distingue la sensación de sequedad del deseo real de beber, que es el dato pertinente para separar los dos patrones.|El lado en que se nota el sabor aporta poco para diferenciar las explicaciones propuestas.|Hablar podría contribuir a la sequedad, pero esta pregunta no aclara la sed ni cuánto desea beber.|La distribución de la pesadez describe otro síntoma sin aclarar la relación entre sequedad y sed.

bowel-form-vs-frequency|inquiry|D|Inquiry: clarify urgency and burning in loose stools
A patient reports recurrent loose stools. You are assessing whether they accompany Damp-Heat in the Intestines or a Spleen Qi deficiency presentation. Which follow-up is most useful for detecting the Damp-Heat features?|Does your appetite usually increase or decrease after a bowel movement?|Are the stools looser on days when you sleep less?|Does the stool volume vary between the first and later bowel movements?|Do you experience sudden urgency with burning at the anus or a strong, foul odor?|Loose stools alone can occur in either proposed pattern.|Urgency together with burning or pronounced foul odor favors Damp-Heat. Spleen Qi deficiency can give loose stools without that cluster of Heat findings.|Appetite can help assess Spleen function, but this question does not seek the more discriminating Heat features.|Sleep timing may explain variation without distinguishing Heat from deficiency.|Comparing volumes does not directly assess Heat or the character of urgency.|This targets urgency and Heat-associated characteristics that make Damp-Heat more plausible.
Un paciente refiere heces sueltas recurrentes. Estás valorando si acompañan a Humedad-Calor en los Intestinos o a deficiencia de Qi de Bazo. ¿Qué repregunta ayuda más a detectar el grupo de hallazgos de Humedad-Calor?|¿Suele aumentar o disminuir su apetito después de evacuar?|¿Las heces son más sueltas los días en que duerme menos?|¿Cambia la cantidad de heces entre la primera evacuación y las posteriores?|¿Tiene urgencia repentina con ardor anal o nota un olor especialmente fétido?|Las heces sueltas por sí solas pueden aparecer en los dos patrones propuestos.|La urgencia junto con ardor u olor marcadamente fétido favorece Humedad-Calor. La deficiencia de Qi de Bazo puede provocar heces sueltas sin ese grupo de signos de Calor.|El apetito ayuda a explorar la función del Bazo, pero esta pregunta no busca los signos de Calor más discriminantes.|El horario de sueño puede explicar variación sin distinguir Calor de deficiencia.|Comparar cantidades no evalúa directamente el Calor ni las características de la urgencia.|Explora la urgencia y los rasgos asociados al Calor que hacen más plausible Humedad-Calor.

appetite-early-satiety|inquiry|B|Inquiry: compare the quality of hunger in Stomach Heat patterns
A patient reports recurring epigastric discomfort and says, “I get hungry often.” You are comparing Full Stomach Heat with Stomach Yin deficiency. Which question most directly clarifies the quality of that hunger?|Does the discomfort occur on weekdays or weekends?|When hunger comes, do you eat readily and feel hungry again soon, or do you feel hungry but have little desire to eat?|How many meals did you eat yesterday?|Does the discomfort feel higher or lower than the navel?|The frequency of hunger alone cannot distinguish the two patterns.|Strong appetite and quickly recurring hunger favor Full Stomach Heat. Hunger with little desire to eat is characteristic of Stomach Yin deficiency.|Day-of-week comparisons may reveal dietary routines but leave the quality of hunger undefined.|This distinguishes strong appetite from hunger without much desire to eat.|A one-day meal count gives limited information about the appetite accompanying each episode.|Location is useful for assessing discomfort, but it does not clarify the hunger described.
Un paciente refiere molestias epigástricas recurrentes y dice: «Me da hambre con frecuencia». Estás comparando Calor Pleno de Estómago con deficiencia de Yin de Estómago. ¿Qué pregunta aclara mejor la naturaleza de esa hambre?|¿La molestia aparece entre semana o los fines de semana?|Cuando le da hambre, ¿come con ganas y vuelve a tener hambre pronto, o siente hambre pero tiene poco deseo de comer?|¿Cuántas comidas hizo ayer?|¿La molestia se siente más arriba o más abajo del ombligo?|La frecuencia del hambre por sí sola no permite distinguir los dos patrones.|El apetito intenso y el hambre que reaparece pronto favorecen Calor Pleno de Estómago. El hambre con poco deseo de comer caracteriza la deficiencia de Yin de Estómago.|Comparar días puede aclarar las rutinas alimentarias, pero no define cómo se siente el hambre.|Distingue el apetito intenso del hambre con poco deseo de comer.|Contar las comidas de un solo día aporta poca información sobre el apetito que acompaña cada episodio.|La localización ayuda a evaluar la molestia, pero no aclara el tipo de hambre que describe.

menstrual-interval-calendar|inquiry|C|Inquiry: compare menstrual pain timing and relief with pressure
A patient reports menstrual pain and you are assessing whether its quality is more consistent with Empty or Full. Which question gathers the most discriminating history?|Do you mark your periods on a calendar or an app?|Do you notice changes in appetite in the week before menstruation?|Is the pain stronger before or after the flow, and does gentle pressure ease or worsen it?|Do you use the same menstrual products for each period?|In traditional assessment, both the stage of the period and the response to pressure help identify an Empty or Full presentation.|Pain after the flow eased by gentle pressure supports Empty. Pain before or during the flow that worsens with pressure supports Full.|The tracking tool does not establish the timing of the pain or its response to touch.|Appetite changes may be relevant to the broader history without directly distinguishing these pain features.|This gathers two features that help interpret the nature of the pain together.|Consistency of product use does not describe the pain pattern.
Una paciente refiere dolor menstrual y estás valorando si sus características concuerdan más con Deficiencia o con Exceso. ¿Qué pregunta obtiene los datos que mejor distinguen estas posibilidades?|¿Registra sus menstruaciones en un calendario o en una aplicación?|¿Nota cambios en el apetito durante la semana previa a la menstruación?|¿El dolor es más intenso antes o después del sangrado y mejora o empeora con presión suave?|¿Usa los mismos productos menstruales en cada período?|En la evaluación tradicional, tanto el momento del ciclo como la respuesta a la presión ayudan a distinguir Deficiencia de Exceso.|El dolor posterior al sangrado que mejora con presión suave apoya Deficiencia. El dolor previo o durante el sangrado que empeora con presión apoya Exceso.|La herramienta de registro no establece cuándo aparece el dolor ni cómo responde al contacto.|Los cambios de apetito pueden aportar a la historia general sin distinguir directamente estas características del dolor.|Obtiene dos características que permiten interpretar juntas la naturaleza del dolor.|Usar los mismos productos menstruales no describe el patrón del dolor.

fatigue-recovery-window|inquiry|D|Inquiry: clarify aversion to wind in an exterior presentation
A patient describes recent mild chills with a stuffy nose. To evaluate the traditional distinction between aversion to wind and a persistent internal sense of Cold, which question is most informative?|Which nostril feels more blocked right now?|Did the nasal obstruction interfere with your sense of smell?|How often do you normally drink warm beverages?|Do drafts trigger the chill and does shelter ease it, or do you feel cold even in a warm room sheltered from wind?|Chills may reflect an exterior presentation or an internal experience of Cold. The relationship to moving air is still unknown.|Discomfort triggered by drafts and relieved in shelter supports aversion to wind. Persistent cold despite shelter and warmth prompts more inquiry into an internal Cold presentation.|Side of nasal obstruction does not clarify whether moving air triggers the chill.|Sense of smell describes an effect of obstruction, separate from the way the chill behaves.|Usual beverage habits do not indicate what happens to the chill under different conditions.|The question compares the symptom in the presence of drafts and in warmth and shelter.
Un paciente refiere escalofríos leves recientes y congestión nasal. Para evaluar la distinción tradicional entre aversión al viento y una sensación interna persistente de Frío, ¿qué pregunta aporta más información?|¿Qué fosa nasal siente más congestionada ahora?|¿La congestión nasal afectó su sentido del olfato?|¿Con qué frecuencia toma normalmente bebidas calientes?|¿Las corrientes de aire le provocan escalofríos y estar a resguardo los alivia, o sigue sintiendo frío aun en una habitación cálida sin corrientes?|Los escalofríos pueden reflejar una presentación exterior o una sensación interna de Frío. Aún falta saber qué relación tienen con las corrientes de aire.|Las molestias provocadas por corrientes y aliviadas a resguardo apoyan aversión al viento. Si el frío persiste con abrigo y calor ambiental, conviene investigar una presentación de Frío interno.|El lado de la congestión nasal no aclara si las corrientes desencadenan los escalofríos.|El olfato describe un efecto de la congestión, distinto de cómo se comportan los escalofríos.|El hábito de tomar bebidas calientes no indica cómo cambia el escalofrío según el ambiente.|Compara el síntoma con corrientes de aire y en un ambiente cálido y resguardado.

prioritize-transport|priorities|B|Planning: address the barrier to follow-up
A patient understands the proposed plan and wants to continue, but a change in transport has led to two missed visits. Which priority is most appropriate when revising the schedule?|Increase the frequency of the originally proposed visits.|Identify feasible visit times or transport options together and agree on a realistic schedule.|Add a more demanding home routine before discussing scheduling.|Schedule the next visit at the same time and send extra reminders.|The patient is willing to continue, and the identified obstacle is access to the visits.|A workable schedule should be agreed before changing the frequency or intensity of care.|More visits increase the demands on transportation.|This addresses the barrier the patient reported and preserves a realistic follow-up plan.|Extra home work increases demands without resolving the scheduling problem.|Reminders address forgetting, but the patient identified transportation as the reason.
Un paciente comprende el plan y quiere seguirlo, pero un cambio de transporte le hizo faltar a dos visitas. ¿Qué prioridad es más apropiada al revisar la programación?|Aumentar la frecuencia de las visitas propuestas inicialmente.|Identificar juntos horarios u opciones de transporte viables y acordar una programación realista.|Añadir una rutina doméstica más exigente antes de hablar del horario.|Mantener el mismo horario y enviar recordatorios adicionales.|El paciente quiere continuar y el obstáculo identificado es el acceso a las consultas.|Conviene acordar un horario viable antes de cambiar la frecuencia o intensidad de la atención.|Más visitas aumentan la necesidad de transporte.|Atiende el obstáculo señalado y conserva un seguimiento viable.|Más tareas en casa aumentan las exigencias sin resolver el problema de horario.|Los recordatorios ayudan frente al olvido, pero en este caso el problema fue el transporte.

pharmacology-anticoagulant-review|pharmacology|C|Pharmacology: medication reconciliation before needling
An adult says a prescriber recently started apixaban. What is the most appropriate step before choosing a needling plan?|Ask the patient to skip the next dose before the session.|Record apixaban as a pain reliever and continue the original plan.|Verify the medication and any bleeding concerns, consider safer options, and coordinate with the prescriber if necessary.|Assume the medication is no longer relevant if the patient has no bruises today.|Apixaban is an anticoagulant. A change in its use makes medication reconciliation pertinent to procedural planning.|Confirming the medication and bleeding context supports an individualized plan without independently altering prescribed therapy.|A patient should not stop an anticoagulant on the acupuncturist's instruction for this appointment.|Apixaban is an anticoagulant, so recording it as an analgesic misses the issue being evaluated.|This verifies the medication, accounts for bleeding risk and recognizes when coordination is needed.|A lack of visible bruises does not establish how the patient will respond to needling.
Una persona adulta refiere que le recetaron apixabán hace poco. ¿Qué paso es más apropiado antes de elegir un plan de punción?|Pedirle que omita la próxima dosis antes de la sesión.|Registrar el apixabán como analgésico y continuar con el plan inicial.|Confirmar la medicación y los antecedentes de sangrado, considerar opciones más seguras y coordinar con quien lo recetó si hace falta.|Suponer que el medicamento carece de importancia si hoy no tiene hematomas.|El apixabán es un anticoagulante. Su inicio reciente hace pertinente revisar la medicación antes de planificar el procedimiento.|Confirmar la medicación y el contexto de sangrado permite individualizar el plan sin modificar por cuenta propia el tratamiento prescrito.|El paciente no debe suspender un anticoagulante por indicación del acupunturista para esta consulta.|El apixabán es un anticoagulante. Registrarlo como analgésico pasa por alto lo que hay que evaluar.|Verifica la medicación, considera el sangrado y reconoce cuándo conviene coordinar con quien prescribió el fármaco.|La ausencia de hematomas visibles no establece cómo responderá el paciente a la punción.

florida-legal-source|floridalaw|D|Florida law: verify state practice requirements
A Florida acupuncture clinic is updating its scope-of-practice policy. Which source should the practitioner consult first for Florida-specific legal requirements?|The CPT coding manual and a payer fee schedule.|A national certification exam outline.|A professional association's discussion forum.|Florida's acupuncture statutes in Chapter 457 and the applicable Florida Board of Acupuncture rules.|The clinic needs the state requirements that govern practice in Florida.|Chapter 457 and the applicable state board rules are the primary sources for that regulatory question.|These sources address coding and payment rather than state practice authority.|A national examination outline describes competencies and does not establish Florida law.|A forum discussion may identify a topic to research and cannot establish the current rule.|The Florida statutes and Board rules directly address the governing requirements.
Una clínica de acupuntura en Florida actualiza su política sobre el alcance profesional. ¿Qué fuente debe consultar primero para conocer los requisitos legales del estado?|El manual de códigos CPT y la tabla de tarifas de una aseguradora.|El temario de un examen nacional de certificación.|Un foro de discusión de una asociación profesional.|El capítulo 457 de los estatutos de Florida y las reglas aplicables de la Junta de Acupuntura de Florida.|La clínica necesita los requisitos estatales que regulan la práctica en Florida.|El capítulo 457 y las reglas pertinentes de la Junta estatal son las fuentes primarias para esa consulta regulatoria.|Estas fuentes tratan de codificación y pagos, no de las atribuciones profesionales en Florida.|El temario nacional describe competencias y no establece la legislación de Florida.|Un foro puede sugerir qué investigar, pero no establece la regla vigente.|Los estatutos y las reglas de la Junta de Florida abordan directamente los requisitos aplicables.

billing-diagnosis-procedure|billingcoding|B|Billing and coding: separate diagnosis and services
A draft claim has a diagnosis field and a field for the acupuncture service documented in the visit note. Which coding approach is appropriate?|Use CPT for both fields if acupuncture was the main service.|Use ICD-10-CM for the supported diagnosis and the applicable CPT code for the documented service.|Use ICD-10-CM for the acupuncture procedure and CPT for the diagnosis.|Use the code for a scheduled service even when the note says it was not performed.|The claim fields describe two different facts: the reason for care and the service performed.|ICD-10-CM represents the documented diagnosis or reason for care. CPT represents the procedure or service provided.|The diagnosis and procedure fields use code sets with distinct purposes.|This matches each code set to the information it represents and relies on the visit note.|This reverses the coding functions.|The schedule is a plan. The claim should reflect the service actually performed and documented.
Un borrador de reclamación tiene un campo para el diagnóstico y otro para el servicio de acupuntura documentado en la nota clínica. ¿Qué criterio de codificación es apropiado?|Usar CPT en ambos campos si la acupuntura fue el servicio principal.|Usar CIE-10-MC para el diagnóstico sustentado y el código CPT aplicable para el servicio documentado.|Usar CIE-10-MC para el procedimiento de acupuntura y CPT para el diagnóstico.|Usar el código del servicio programado aunque la nota diga que no se realizó.|Los campos describen dos hechos diferentes: el motivo de atención y el servicio realizado.|CIE-10-MC, o ICD-10-CM, representa el diagnóstico o motivo de atención documentado. CPT representa el procedimiento o servicio prestado.|El diagnóstico y el procedimiento se representan con sistemas de codificación de funciones distintas.|Asigna cada sistema al dato que le corresponde y se basa en la nota clínica.|Invierte las funciones de ambos sistemas.|La agenda refleja lo previsto. La reclamación debe reflejar el servicio efectivamente realizado y documentado.

modify-review-adherence|modifyplan|A|Plan adjustment: distinguish lack of exposure from lack of effect
At follow-up, a patient reports no benefit from an agreed home routine and then explains they could complete it only once because the instructions were hard to follow. What is the most useful next step?|Clarify which instruction caused difficulty, agree on a simpler routine and reassess after a feasible trial.|Double the prescribed duration so the next session produces a measurable effect.|Conclude the approach failed and abandon the patient's functional goal.|Keep the instructions exactly the same and wait for another month before discussing them.|The patient had very limited exposure to the routine because of a specific barrier.|A feasible trial after clarifying instructions provides a better basis for judging the response.|This removes an identified barrier and sets up an interpretable reassessment.|A longer routine increases burden before resolving the instruction problem.|The available information does not establish lack of effect from a feasible trial.|Waiting leaves the stated barrier in place and may produce the same unusable follow-up information.
En el seguimiento, un paciente dice que una rutina en casa no le ayudó. Explica que solo pudo hacerla una vez porque las instrucciones eran difíciles de seguir. ¿Qué paso resulta más útil?|Aclarar qué instrucción presentó dificultad, acordar una rutina más sencilla y reevaluar tras una prueba viable.|Duplicar la duración indicada para obtener un efecto medible en la próxima sesión.|Concluir que el abordaje fracasó y abandonar el objetivo funcional del paciente.|Mantener exactamente las mismas instrucciones y esperar otro mes para hablar de ellas.|El paciente apenas probó la rutina porque encontró un obstáculo concreto.|Aclarar las instrucciones y acordar una prueba que pueda realizar permitirá valorar mejor la respuesta.|Elimina el obstáculo identificado y permite interpretar la próxima reevaluación.|Una rutina más larga aumenta la exigencia antes de resolver la dificultad con las instrucciones.|La información disponible no demuestra falta de efecto tras una prueba viable.|Esperar conserva el obstáculo y puede dejar un seguimiento igualmente difícil de interpretar.

modify-worsening-new-sign|modifyplan|D|Plan adjustment: respond to new weakness
A patient being followed for stable low back discomfort reports new foot weakness and says the foot now catches when walking. Which change is most appropriate before continuing routine care?|Continue the previous plan because pain intensity has not changed.|Increase local treatment because walking is more difficult.|Wait for the usual follow-up interval and reassess only if discomfort increases.|Pause routine care and arrange prompt medical evaluation of the new weakness.|New weakness and a change in walking are different from the previously stable discomfort.|A new motor change needs medical assessment. The earlier routine plan was based on a different presentation.|An unchanged pain rating does not explain the new motor symptom.|Intensifying local treatment would delay assessment of the change in function.|Waiting for a pain increase overlooks the new weakness as a reason to act now.|This recognizes the change and prioritizes timely assessment before routine care resumes.
Un paciente en seguimiento por molestias lumbares estables refiere debilidad nueva en un pie que ahora se le engancha al caminar. ¿Qué cambio conviene hacer antes de continuar la atención habitual?|Continuar el plan previo porque la intensidad del dolor no ha cambiado.|Intensificar el tratamiento local porque le cuesta más caminar.|Esperar al seguimiento habitual y reevaluar solo si aumenta la molestia.|Pausar la atención habitual y coordinar una evaluación médica pronta de la debilidad nueva.|La debilidad y el cambio al caminar son hallazgos distintos de la molestia previamente estable.|El cambio motor requiere evaluación médica. El plan habitual se basaba en una presentación diferente.|Una puntuación de dolor igual no explica el síntoma motor nuevo.|Intensificar el tratamiento local retrasaría la evaluación del cambio funcional.|Esperar a que aumente el dolor pasa por alto la debilidad como motivo para actuar ahora.|Reconoce el cambio y prioriza su evaluación oportuna antes de reanudar la atención habitual.

modify-improved-maintenance|modifyplan|C|Plan adjustment: step down after sustained improvement
A patient has maintained the agreed activity goal for several weeks and wants fewer visits. There are no new concerns. Which follow-up plan best reflects this response?|Keep the original frequency until every mild symptom has disappeared.|End follow-up without agreeing on what to watch for.|Try a longer interval, continue tracking the goal and agree on when to contact the clinic.|Increase visit frequency to prevent any chance of a setback.|The agreed functional goal has held over several weeks and the patient prefers fewer visits.|A planned reduction with a monitoring and contact threshold tests whether the gain is sustainable.|Continuing at the same frequency disregards the sustained progress and the preference expressed.|Ending without follow-up criteria gives the patient little direction if function worsens.|This matches the improvement, respects the preference and defines how to respond to a setback.|A higher frequency has no support in the findings presented.
Un paciente ha mantenido durante varias semanas el objetivo de actividad acordado y quiere espaciar las visitas. No hay problemas nuevos. ¿Qué plan de seguimiento responde mejor a esta evolución?|Mantener la frecuencia inicial hasta que desaparezcan incluso las molestias leves.|Terminar el seguimiento sin acordar qué debe observar.|Probar un intervalo mayor, seguir midiendo el objetivo y acordar cuándo contactar a la clínica.|Aumentar la frecuencia para impedir cualquier posibilidad de recaída.|El objetivo funcional se mantuvo durante varias semanas y el paciente prefiere menos visitas.|Espaciar las visitas de forma acordada y definir cuándo contactar permite comprobar si el progreso se mantiene.|Conservar la misma frecuencia pasa por alto el progreso sostenido y la preferencia expresada.|Terminar sin criterios de seguimiento deja al paciente sin orientación si empeora la función.|Responde a la mejoría, respeta la preferencia y define cómo actuar ante un retroceso.|El cuadro descrito no justifica una mayor frecuencia.

communication-first-visit-consent|explainplan|A|Communication: respond to a concern about needling
A patient agrees to discuss acupuncture but says previous needle experiences were upsetting. Which response best explains the plan and respects the patient's decision?|Ask what concerns them, explain the sensations and alternatives, and agree on how they can pause or decline.|Start the procedure with fewer needles and explain them as you go.|Tell the patient the treatment always feels painless.|Provide a consent form and use the signature as the sole check of understanding.|The patient expressed concern before agreeing to a procedure.|Exploring the concern, discussing options and agreeing on a stop signal support an informed choice.|This addresses the concern and gives the patient a clear way to control whether care proceeds.|Starting before the discussion assumes agreement that the patient has not given.|A promise of no pain is unreliable and leaves the concern unaddressed.|A signature can document consent, but it does not show that the patient's concern was discussed or understood.
Un paciente acepta hablar de acupuntura y cuenta que otras experiencias con agujas fueron desagradables. ¿Qué respuesta explica mejor el plan y respeta su decisión?|Preguntar qué le preocupa, explicar las sensaciones y las alternativas y acordar cómo puede pedir una pausa o rechazar el procedimiento.|Empezar con menos agujas e ir explicando el procedimiento sobre la marcha.|Afirmar que el tratamiento es siempre indoloro.|Entregar un formulario de consentimiento y usar la firma como única comprobación de lo entendido.|El paciente expresó una preocupación antes de aceptar un procedimiento.|Explorar esa preocupación, explicar las opciones y acordar una señal de pausa favorece una decisión informada.|Atiende la preocupación y permite al paciente decidir si se continúa.|Empezar antes de hablar supone una autorización que el paciente todavía no ha dado.|Prometer que nunca habrá dolor es poco fiable y deja la preocupación sin explorar.|La firma puede documentar el consentimiento, pero no muestra que se haya hablado de la preocupación ni que el paciente haya entendido.

communication-dietary-conflict-preference|explainplan|C|Communication: explain two reasonable care choices
A patient has misunderstood a proposed home activity as a requirement for receiving care. There are two reasonable ways to pursue the goal. How should the clinician explain the plan?|Present the original activity again as the most efficient choice and schedule follow-up.|Ask the patient to choose immediately before explaining the two options.|Explain what each option involves, ask what fits the patient's circumstances and confirm the choice in their own words.|Remove the home activity from the plan without asking what the patient prefers.|The patient believes a proposed activity is mandatory, which can affect their decision.|Explaining the alternatives and checking understanding clarifies choice and helps identify a feasible plan.|Repeating one option may reinforce the misunderstanding about obligation.|An immediate choice with little information does not resolve the misunderstanding.|This makes the choice explicit, incorporates patient circumstances and checks understanding.|Automatically dropping the activity assumes a preference the patient has not stated.
Un paciente entendió que debía realizar una actividad en casa para poder recibir atención. Hay dos formas razonables de abordar el objetivo. ¿Cómo debe explicarle el plan el profesional?|Presentar de nuevo la actividad inicial como la más eficiente y programar el seguimiento.|Pedirle que elija inmediatamente antes de explicarle en qué consisten las opciones.|Explicar qué implica cada opción, preguntar cuál se ajusta a sus circunstancias y pedirle que explique su elección con sus propias palabras.|Retirar la actividad en casa sin preguntar qué prefiere el paciente.|El paciente cree que la actividad es obligatoria, algo que puede influir en su decisión.|Explicar las alternativas y comprobar lo entendido aclara la posibilidad de elegir y ayuda a encontrar un plan viable.|Insistir en una sola opción puede reforzar el malentendido de que es obligatoria.|Elegir de inmediato con poca información no resuelve el malentendido.|Aclara que hay una elección, toma en cuenta las circunstancias y comprueba qué entendió el paciente.|Retirar automáticamente la actividad supone una preferencia que el paciente no ha expresado.

selfcare-standing-break|selfcare|B|Self-care: plan around prolonged standing at work
A patient reports mild recurrent foot fatigue after long periods standing at work. Short seated breaks help, and one scheduled break is available during each shift. Which self-care plan best fits this routine?|Plan all recovery activities for a day off and leave shifts unchanged.|Use the scheduled break to unload the feet briefly and note how fatigue varies by the end of the shift.|Add a long walking session during the only break to increase daily activity.|Wait until the fatigue is at its worst before taking any break.|The patient has identified an activity that aggravates symptoms and a short measure that helps.|Using a break that already exists makes the plan feasible and lets the patient compare end-of-shift fatigue.|A day-off plan misses the time when the symptoms accumulate.|It applies a tolerated strategy at an available time and includes a follow-up measure.|More time on the feet during the break conflicts with the reported benefit of unloading.|Waiting until symptoms peak misses the scheduled opportunity to test preventive pacing.
Un paciente refiere fatiga leve recurrente en los pies tras pasar mucho tiempo de pie en el trabajo. Descansar sentado unos minutos le ayuda y tiene una pausa programada por turno. ¿Qué plan de autocuidado se adapta mejor a su rutina?|Dejar todas las medidas de recuperación para un día libre y mantener los turnos igual.|Aprovechar la pausa programada para descargar los pies y observar cómo cambia la fatiga al final del turno.|Hacer una caminata larga durante la única pausa para aumentar la actividad diaria.|Esperar a que la fatiga sea máxima antes de tomar cualquier pausa.|El paciente identificó una actividad que empeora los síntomas y una medida breve que le ayuda.|Usar una pausa que ya existe hace viable el plan y permite comparar la fatiga al final del turno.|Un plan para el día libre deja sin atender el momento en que se acumulan los síntomas.|Aplica una medida tolerada en un momento disponible e incluye un resultado que se puede observar.|Pasar más tiempo de pie durante la pausa va en contra del alivio que el paciente nota al descargar los pies.|Esperar hasta el máximo de fatiga desaprovecha la pausa programada para probar una medida preventiva.

selfcare-heat-sensation-check|selfcare|D|Self-care: adapt warming advice to reduced sensation
A patient asks about a heating pad for home care and reports reduced temperature sensation in the area. What advice best adapts self-care to that finding?|Increase the temperature until warmth can be felt.|Use the pad during sleep so the application stays long enough to help.|Wrap the pad in a towel and rely on comfort to decide when to stop.|Avoid direct home heat on that area and review alternatives that do not depend on sensing excessive warmth.|Reduced temperature sensation makes it harder for the patient to detect an unsafe level of heat.|Select a self-care option that does not depend on that impaired protective feedback.|Turning up the heat makes an injury easier to miss.|Application during sleep further reduces monitoring.|A towel changes heat transfer, but the patient still cannot reliably tell when the heat is excessive.|This adapts care to the sensory finding and allows a safer alternative to be discussed.
Un paciente pregunta por el uso de una almohadilla térmica en casa y refiere que distingue mal la temperatura en esa zona. ¿Qué consejo adapta mejor el autocuidado a ese hallazgo?|Subir la temperatura hasta que pueda sentir calor.|Usar la almohadilla mientras duerme para aplicar el calor durante más tiempo.|Envolver la almohadilla en una toalla y guiarse por la sensación de comodidad para retirarla.|Evitar el calor directo en esa zona y valorar alternativas que no dependan de detectar calor excesivo.|La sensibilidad reducida dificulta que el paciente detecte una temperatura peligrosa.|Conviene elegir una medida que no dependa de esa señal sensitiva protectora.|Subir la temperatura facilita que una lesión pase inadvertida.|Aplicarla durante el sueño dificulta todavía más la vigilancia.|La toalla modifica la transmisión de calor, pero el paciente sigue sin poder detectar de forma fiable un exceso.|Adapta el cuidado al hallazgo sensitivo y permite considerar una alternativa más segura.

diet-late-meals-timing|diet|A|Nutrition: test meal timing while keeping foods stable
A patient tolerates the same evening meal on early shifts but reports fullness when eating it shortly before bed on late shifts. Which initial dietary trial best tests the history?|On late-shift days, try an earlier meal when feasible and track fullness while keeping the foods and portion similar.|Change all ingredients, the meal size and the timing at once.|Stop eating all grains because the evening meal contains rice.|Keep the late schedule and add an unfamiliar supplement to every meal.|The foods and portion are comparable while the timing differs.|Changing meal timing alone helps assess whether the shorter interval before bed matters.|This tests the variable suggested by the history and gives the patient a clear measure to record.|Changing multiple variables obscures what affected the symptoms.|The same rice-containing meal is tolerated earlier, so there is little basis for eliminating grains.|The supplement introduces a new variable and leaves the timing unchanged.
Un paciente tolera la misma cena cuando trabaja temprano, pero siente plenitud si la come poco antes de acostarse tras un turno tardío. ¿Qué prueba inicial evalúa mejor ese antecedente?|Los días de turno tardío, intentar cenar antes cuando sea viable y registrar la plenitud manteniendo alimentos y porciones similares.|Cambiar de una vez todos los ingredientes, el tamaño de la comida y el horario.|Suprimir todos los cereales porque la cena contiene arroz.|Mantener el horario tardío y añadir un suplemento nuevo a cada comida.|Los alimentos y las porciones son comparables. Lo que cambia es el horario.|Modificar solo el horario permite explorar si influye el intervalo más corto antes de acostarse.|Prueba el cambio sugerido por el relato y da al paciente un resultado concreto que registrar.|Cambiar varias cosas a la vez dificulta saber cuál influyó en los síntomas.|La misma cena con arroz se tolera más temprano, de modo que hay poco fundamento para eliminar todos los cereales.|El suplemento añade otra variable y conserva el horario tardío.

diet-fiber-tolerance-trial|diet|B|Nutrition: make a measurable gradual dietary change
A patient with a medically evaluated bowel complaint wants to include more fiber. A sudden large increase previously caused bloating. Which plan best uses their experience?|Try several new high-fiber foods in large servings immediately.|Start with one tolerated fiber-containing food in a small portion, increase gradually if tolerated and track bowel symptoms.|Avoid every fiber-containing food indefinitely because of the prior bloating.|Keep the same intake and judge success from weight changes alone.|The prior difficulty occurred when fiber increased abruptly.|A gradual trial with a single familiar food gives the patient a manageable change and a way to assess tolerance.|Large simultaneous increases repeat the condition associated with bloating and obscure which food was tolerated.|This adjusts the pace, limits variables and tracks the outcome that matters to the patient.|One response to an abrupt increase does not establish that all fiber-containing foods need to be excluded.|Weight does not measure bowel tolerance, and the suggested plan makes no dietary change.
Un paciente con molestias intestinales ya evaluadas quiere incorporar más fibra. Un aumento grande y repentino le causó distensión anteriormente. ¿Qué plan aprovecha mejor esa experiencia?|Probar de inmediato varios alimentos nuevos ricos en fibra en porciones grandes.|Empezar con una porción pequeña de un alimento con fibra que tolere, aumentarla gradualmente según la tolerancia y registrar los síntomas intestinales.|Evitar indefinidamente todos los alimentos que contienen fibra por la distensión anterior.|Mantener la misma ingesta y evaluar el resultado solo por los cambios de peso.|La dificultad anterior se presentó al aumentar la fibra bruscamente.|Probar de forma gradual un solo alimento conocido ofrece un cambio manejable y permite valorar la tolerancia.|Aumentar mucho varios alimentos a la vez repite la situación asociada a distensión y dificulta saber qué se toleró.|Ajusta el ritmo, reduce las variables y observa un resultado pertinente para el paciente.|Una respuesta a un aumento repentino no justifica eliminar todos los alimentos con fibra.|El peso no mide la tolerancia intestinal y el plan propuesto no cambia la alimentación.
QUESTIONS;

$letters = ['A', 'B', 'C', 'D'];
$classification = [
    'inquiry' => ['assessment', 'diagnostics', 'inquiry', 'ch24'],
    'priorities' => ['planning', 'strategies', 'priorities', 'ch69'],
    'modifyplan' => ['planning', 'strategies', 'modifyplan', 'ch69'],
    'explainplan' => ['planning', 'strategies', 'explainplan', 'ch69'],
    'selfcare' => ['planning', 'prevention', 'selfcare', 'unclassified'],
    'diet' => ['planning', 'nutrition', 'diet', 'unclassified'],
    'pharmacology' => ['planning', 'pharmacology', 'priorities', 'unclassified'],
    'floridalaw' => ['planning', 'floridalaw', 'priorities', 'unclassified'],
    'billingcoding' => ['planning', 'billingcoding', 'priorities', 'unclassified'],
];
$source = [
    'floridalaw' => 'Florida Statutes, Chapter 457 · Florida Board of Acupuncture rules',
    'billingcoding' => 'CMS · ICD-10-CM diagnosis coding and CPT service coding',
    'pharmacology' => 'FDA · ELIQUIS (apixaban) prescribing information, sections 5.1 and 5.2',
];
$initialinquiry = [
    'FOM-00b88891c2139a8564339c48' => 'd1ba34c9fd875dad71f3f87a7f11f7ee95be233b45dec4c230ff7cffaa8096f3',
    'FOM-22bbe9a0daaed416698c4b24' => '40615be48548793c0a7bb039def48f1b8d63f9a2c80e31bc1126f00a116e87fc',
    'FOM-2ecb5e76ba7b08748b7c3ad6' => 'edad54ec63a376e7204168900085515853138728f8ac78bb1597730e54285ad9',
    'FOM-a37f53e1e3bb0d85f744fefa' => 'f92ebbbdd9f2a4cff59cfe9c28f162426e9e42e2db60f7174dfbeb384ae997ce',
    'FOM-dc5cecce8be17fb7e9eb6cc0' => '8392a15a7043246fa31a153b115683b65d15552a2d036350239f91d96d14ab5b',
    'FOM-e340bfa1f2767caf0e015e69' => '71b59b77842ab84282a77a973ab28e4a6327583a2ffc7a1e0ec1fc0bf8f37990',
];
$normalize = static fn(string $text): string =>
    trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($text)));
$phrases = static function (string $stem): array {
    $words = explode(' ', $stem);
    $triples = [];
    for ($index = 0; $index + 2 < count($words); $index++) {
        $triples[implode(' ', array_slice($words, $index, 3))] = true;
    }
    return $triples;
};

try {
    $adminid = (int)get_admin()->id;
    $drafts = [];
    foreach (explode("\n\n", trim($bank)) as $entry) {
        [$header, $english, $spanish] = explode("\n", $entry, 3);
        [$slug, $type, $key, $topic] = explode('|', $header, 4);
        [$domain, $category, $area, $chapter] = $classification[$type];
        $content = ['correctLabel' => $key];
        foreach (['en' => $english, 'es' => $spanish] as $locale => $text) {
            $fields = explode('|', $text);
            if (count($fields) !== 11) {
                throw new InvalidArgumentException("Faltan campos de $locale en $topic.");
            }
            $content[$locale] = [
                'prompt' => $fields[0],
                'options' => array_combine($letters, array_slice($fields, 1, 4)),
                'inference' => $fields[5],
                'inference2' => $fields[6],
                'reasons' => array_combine($letters, array_slice($fields, 7, 4)),
            ];
        }
        $draft = block_myprogress_foundations_validate_draft($content);
        block_myprogress_foundations_require_mock_feedback($draft);
        $id = 'FOM-' . substr(hash('sha256', 'Foundations Exam 5 completion:' . $slug), 0, 24);
        $drafts[$id] = $draft + [
            'questionId' => $id,
            'topic' => $topic,
            'source' => $source[$type] ?? 'Original Foundations bilingual draft · Exam 5',
            'domain' => $domain,
            'category' => $category,
            'chapter' => $chapter,
            'status' => 'draft',
            'reviewExam' => $examnumber,
            'updated' => time(),
            'updatedBy' => $adminid,
        ] + ($domain === 'assessment' ? ['assessmentMethod' => $area] : ['outlineArea' => $area]);
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Vuelve a ejecutar el mismo comando.');
    }
    try {
        if (!in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
                || is_file("$directory/exam-$examnumber.json")) {
            throw new DomainException('Exam 5 debe existir y seguir en preparación.');
        }
        $revisions = [];
        $saved = block_myprogress_foundations_read_drafts($directory, $revisions);
        if ($revisiononly) {
            $fingerprint = static fn(array $draft): string => hash('sha256', json_encode([
                $draft['topic'], $draft['correctLabel'], $draft['en'], $draft['es'],
            ], JSON_THROW_ON_ERROR));
            $updated = 0;
            foreach ($initialinquiry as $id => $originalhash) {
                $current = $saved[$id] ?? null;
                if ($current === null || ($current['status'] ?? '') !== 'draft'
                        || ($current['reservedExam'] ?? $current['reviewExam'] ?? null) !== $examnumber
                        || ($current['assessmentMethod'] ?? '') !== 'inquiry') {
                    continue;
                }
                if ($fingerprint($current) !== $originalhash) {
                    echo "Se conservó la versión existente: {$current['topic']}\n";
                    continue;
                }
                $replacement = array_intersect_key($drafts[$id], array_flip(['topic', 'correctLabel', 'en', 'es', 'updated', 'updatedBy']));
                block_myprogress_foundations_write_draft($directory, $id, $replacement + $current, $revisions[$id]);
                $updated++;
            }
            echo "Exam 5: $updated borradores de interrogatorio actualizados.\n";
            echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
                . '?lang=es&exam=5&statusfilter=examdraft&methodfilter=inquiry#foundations-saved-drafts' . PHP_EOL;
            return;
        }
        $candidates = array_column(json_decode(require($moodleroot . '/blocks/myprogress/foundations-exam-candidates.php'),
            true, 32, JSON_THROW_ON_ERROR), null, 'questionId');
        $corpus = $saved + $candidates;
        foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
            $snapshot = json_decode(file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
            $corpus += array_column($snapshot['questions'] ?? [], null, 'questionId');
        }
        $index = static function (array $question, array &$stems) use ($normalize, $phrases): void {
            foreach (['en', 'es'] as $locale) {
                $stem = $normalize($question[$locale]['prompt'] ?? '');
                if ($stem !== '') {
                    $stems[$locale][$stem] = $phrases($stem);
                }
            }
        };
        $stems = ['en' => [], 'es' => []];
        foreach ($corpus as $question) {
            $index($question, $stems);
        }
        $matches = static function (array $question) use (&$stems, $normalize, $phrases): bool {
            foreach (['en', 'es'] as $locale) {
                $stem = $normalize($question[$locale]['prompt']);
                if (isset($stems[$locale][$stem])) {
                    return true;
                }
                $triples = $phrases($stem);
                foreach ($stems[$locale] as $other) {
                    $shared = count(array_intersect_key($triples, $other));
                    if ($shared >= 5 && 2 * $shared / (count($triples) + count($other)) >= 0.75) {
                        return true;
                    }
                }
            }
            return false;
        };
        $covered = block_myprogress_foundations_exam_questions($saved, $examnumber)
            + array_filter($saved, static fn(array $question): bool =>
                $question['status'] === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber);
        $topiccounts = array_count_values(array_column($covered, 'category'));
        $goals = block_myprogress_foundations_editorial_topics('en');
        $missingtopics = array_diff_key($goals, $topiccounts);
        $new = ['assessment' => 0, 'planning' => 0];

        // If the inventory has changed, fill uncovered course topics first, one question per topic.
        foreach ([true, false] as $prioritize) {
            foreach ($drafts as $id => $draft) {
                $category = $draft['category'];
                $priority = isset($missingtopics[$category]);
                if ($prioritize !== $priority || isset($saved[$id]) || is_file("$directory/$id.json")) {
                    continue;
                }
                $method = block_myprogress_foundations_assessment_method($draft, $candidates);
                if (!block_myprogress_foundations_has_exam_slot($covered, $draft['domain'], $method, $candidates)) {
                    continue;
                }
                if ($matches($draft)) {
                    echo "Omitida por coincidencia con el banco: {$draft['topic']}\n";
                    continue;
                }
                block_myprogress_foundations_write_draft($directory, $id, $draft, '');
                $covered[$id] = $draft;
                $new[$draft['domain']]++;
                $index($draft, $stems);
                unset($missingtopics[$category]);
            }
        }
        printf("Exam 5: %d borradores nuevos (%d de interrogatorio y %d de planificación).\n",
            array_sum($new), $new['assessment'], $new['planning']);
    } finally {
        $lock->release();
    }

    echo $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php'
        . '?lang=es&exam=5&statusfilter=examdraft#foundations-saved-drafts' . PHP_EOL;
} catch (Exception $failure) {
    fwrite(STDERR, "Moodle detuvo la carga: " . $failure->getMessage() . PHP_EOL);
    exit(1);
}
