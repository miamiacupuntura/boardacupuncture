<?php
// This file is part of Moodle - http://moodle.org/.

/** Load the Exam 5 completion batch into Moodle's private draft store. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodleroot = $argv[1] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');

$examnumber = 5;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$bank = <<<'QUESTIONS'
itch-topical-exposure|inquiry|A|Inquiry: establish the timing of a new topical exposure
An adult reports itching on the forearms and recently changed skin products. Which question best tests the timing of that exposure?|When did you first use each new product, and how soon after use does itching start?|Which kind of sleeves do you prefer to wear?|Which skin product has the most pleasant scent?|Have you ever had itching on a different part of the body?|The symptoms and the change in products are both known, but their timing relative to each other is unclear.|Asking about first use and the interval after each exposure makes it possible to compare the sequence without assuming causation.|This establishes whether exposure preceded symptoms and whether the sequence repeats.|Clothing might be relevant later, but preference alone gives no exposure timeline.|Scent preference does not establish use or symptom timing.|Previous itching gives background without clarifying the current exposure.
Una persona adulta refiere picor en los antebrazos y cambió recientemente sus productos para la piel. ¿Qué pregunta evalúa mejor el momento de esa exposición?|¿Cuándo usó por primera vez cada producto nuevo y cuánto tarda en comenzar el picor después de usarlo?|¿Qué tipo de mangas prefiere llevar?|¿Qué producto tiene el aroma más agradable?|¿Ha sentido picor alguna vez en otra parte del cuerpo?|Se conocen los síntomas y el cambio de productos, pero falta aclarar su relación temporal.|Preguntar por el primer uso y el intervalo tras cada exposición permite comparar la secuencia sin dar por sentada la causa.|Aclara si la exposición precedió a los síntomas y si la secuencia se repite.|La ropa podría investigarse después, pero la preferencia no establece la cronología de la exposición.|La preferencia por un aroma no establece el uso ni el momento de los síntomas.|El picor previo aporta antecedentes, pero no aclara la exposición actual.

urgency-without-volume|inquiry|C|Inquiry: distinguish urinary frequency from increased volume
A patient says, “I am passing much more urine.” They describe more trips to the bathroom without mentioning amounts. What should the interviewer ask first to clarify what changed?|What was the color of the urine last time?|How long do you wait before going to the bathroom?|About how much do you pass each time now, and how does that compare with before?|Do you drink water from a bottle or a glass?|The patient has described increased frequency. The amount passed remains unknown.|Comparing the volume per trip with the baseline helps distinguish frequent small voids from an increase in output.|Color is a separate finding and cannot resolve how much urine was passed.|Waiting time may help characterize urgency without establishing output.|Asking about amount per void addresses the ambiguity in the patient's report.|The container gives little information about urine output. Fluid intake can be explored separately.
Un paciente dice: «Estoy orinando mucho más». Refiere más idas al baño sin mencionar cantidades. ¿Qué debe preguntar primero el entrevistador para aclarar qué cambió?|¿De qué color era la orina la última vez?|¿Cuánto tiempo espera antes de ir al baño?|¿Cuánta orina elimina aproximadamente cada vez y cómo se compara esa cantidad con la de antes?|¿Bebe agua de una botella o de un vaso?|El paciente ha descrito mayor frecuencia. Aún se desconoce la cantidad eliminada.|Comparar el volumen por micción con el habitual ayuda a distinguir micciones frecuentes y escasas de un aumento de la producción.|El color es un hallazgo distinto y no aclara cuánto orinó.|El tiempo de espera puede ayudar a caracterizar la urgencia sin determinar la cantidad.|Preguntar cuánto elimina cada vez aclara la ambigüedad del relato.|El recipiente aporta poca información sobre lo que orina. La ingesta se puede explorar por separado.

bowel-form-vs-frequency|inquiry|D|Inquiry: clarify the patient's use of diarrhea
A patient reports diarrhea on most mornings, then says the stools sometimes look normal. Which question most directly clarifies what the patient means by diarrhea?|At what time do you usually eat dinner?|Do you usually drink tea with breakfast?|What color are your stools on days you feel well?|On mornings you call diarrhea, what is the stool consistency and how many times do you pass stool?|The word diarrhea may refer in this account to stool form, frequency or both.|Asking about both features on the mornings in question converts the label into an observable history.|Dinner timing may identify a factor later without clarifying the bowel change.|Breakfast drinks are possible triggers, but this leaves the symptom undefined.|Color on well days does not establish what occurs on the affected mornings.|The question identifies consistency and frequency during the episodes the patient describes.
Un paciente refiere diarrea casi todas las mañanas, pero comenta que a veces las heces tienen aspecto normal. ¿Qué pregunta aclara mejor qué entiende por diarrea?|¿A qué hora suele cenar?|¿Suele tomar té con el desayuno?|¿De qué color son sus heces los días en que se siente bien?|En las mañanas que describe como diarrea, ¿qué consistencia tienen las heces y cuántas veces evacúa?|En este relato, la palabra diarrea podría referirse a la consistencia, la frecuencia o ambas.|Preguntar por las dos características durante las mañanas afectadas convierte esa etiqueta en hallazgos concretos.|La hora de la cena puede explorarse después, pero no aclara qué cambió en las deposiciones.|La bebida del desayuno podría influir, aunque la pregunta deja el síntoma sin definir.|El color en los días sin molestias no aclara lo que sucede en las mañanas afectadas.|La pregunta identifica la consistencia y la frecuencia durante los episodios descritos.

appetite-early-satiety|inquiry|B|Inquiry: separate low appetite from early fullness
A patient describes a poor appetite but says meals still smell appealing. Which follow-up best distinguishes low appetite from early satiety?|Which dishes smell most appealing to you?|Are you hungry before eating, and how much can you eat before you feel full?|How often do you cook instead of eating out?|Which beverages do you choose with meals?|The appeal of food does not establish how much hunger the patient feels before eating.|Hunger before meals and fullness after a few bites are separate observations. Asking about both clarifies why intake is reduced.|Favorite aromas do not establish hunger or the point at which fullness begins.|This compares desire to eat with how quickly fullness occurs during the meal.|Cooking frequency may affect routine, but it does not distinguish these two symptoms.|Beverage choices add dietary context without identifying the onset of fullness.
Un paciente refiere poco apetito, aunque los olores de la comida todavía le resultan agradables. ¿Qué pregunta distingue mejor la falta de apetito de la saciedad precoz?|¿Qué platos tienen el olor más agradable para usted?|¿Tiene hambre antes de comer y cuánto puede comer antes de sentirse lleno?|¿Con qué frecuencia cocina en casa en lugar de comer fuera?|¿Qué bebidas suele elegir con las comidas?|Que la comida resulte atractiva no establece cuánto apetito tiene antes de comer.|El hambre previa y la sensación de llenura tras pocos bocados son observaciones distintas. Preguntar por ambas aclara por qué come menos.|Los aromas favoritos no aclaran el hambre ni el momento en que aparece la llenura.|Compara el deseo de comer con la rapidez con que aparece la saciedad.|La frecuencia con que cocina describe su rutina, pero no distingue los dos síntomas.|Las bebidas aportan contexto alimentario sin identificar cuándo empieza la llenura.

menstrual-interval-calendar|inquiry|A|Inquiry: determine variation in menstrual cycle length
A patient describes several menstrual cycles as irregular. You already know how many days each episode of bleeding lasted. What would best show whether the cycle intervals changed?|What were the first days of your last four periods?|On which bleeding day did you change protection most often?|What color was the blood on the last day of each period?|How severe were cramps on the days you bled?|The duration of each episode describes days of bleeding. Cycle intervals require dates of onset.|Comparing first-day dates measures one onset to the next and shows variation across cycles.|The onset dates allow the clinician to calculate and compare intervals.|Use of protection helps estimate flow and does not measure the cycle interval.|Color adds information about the bleeding itself without establishing when the cycles started.|Cramp severity describes a symptom rather than the gap between onset dates.
Una paciente describe varios ciclos menstruales como irregulares. Ya se sabe cuántos días duró cada sangrado. ¿Qué dato mostraría mejor si cambiaron los intervalos de los ciclos?|¿En qué fecha empezó cada una de sus últimas cuatro menstruaciones?|¿En qué día del sangrado cambió con más frecuencia su protección menstrual?|¿De qué color era la sangre en el último día de cada menstruación?|¿Qué intensidad tuvieron los cólicos durante el sangrado?|La duración de cada episodio describe los días de sangrado. El intervalo del ciclo requiere las fechas de inicio.|Comparar las fechas del primer día permite medir de un inicio al siguiente y detectar variaciones entre ciclos.|Las fechas de inicio permiten calcular y comparar los intervalos.|El uso de protección orienta sobre el flujo, pero no mide el intervalo del ciclo.|El color describe el sangrado sin establecer cuándo empezó el ciclo.|La intensidad de los cólicos describe un síntoma, no el intervalo entre comienzos.

fatigue-recovery-window|inquiry|D|Inquiry: determine the recovery window after daily exertion
A patient says they feel exhausted after doing errands. You have established which errands trigger symptoms. Which question best clarifies recovery?|What store do you usually visit first?|Do you prefer company when you run errands?|How many days a week do you leave home?|After a typical outing, how long does it take to feel back to your usual level of energy?|The activity that triggers fatigue is already known.|Recovery is the interval from the exertion until the patient's energy returns to baseline. Asking about time measures it directly.|The first stop adds detail about the route without establishing recovery time.|Company could change the experience but does not tell when the fatigue resolves.|Frequency of outings measures exposure, not recovery after one outing.|The question asks for a timed return to the patient's own baseline.
Un paciente dice que queda agotado después de hacer mandados. Ya se sabe cuáles desencadenan los síntomas. ¿Qué pregunta aclara mejor la recuperación?|¿A qué tienda suele ir primero?|¿Prefiere hacer los mandados acompañado?|¿Cuántos días por semana sale de casa?|Después de una salida típica, ¿cuánto tarda en recuperar su nivel habitual de energía?|Ya se conoce la actividad que desencadena la fatiga.|La recuperación abarca desde el esfuerzo hasta que vuelve la energía habitual. Preguntar cuánto tarda permite medir ese intervalo.|La primera parada aporta información del recorrido sin establecer cuánto tarda en recuperarse.|La compañía puede cambiar la experiencia, pero no indica cuándo desaparece la fatiga.|La frecuencia de salidas mide la exposición, no la recuperación después de una salida.|La pregunta mide el tiempo que tarda en volver a su nivel habitual.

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
        $saved = block_myprogress_foundations_read_drafts($directory);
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
