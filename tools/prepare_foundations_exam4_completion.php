<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Prepare the bilingual Exam 4 completion drafts and a separate Quiz source revision.
 *
 * Usage: php prepare_foundations_exam4_completion.php [Moodle root]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('CLI_SCRIPT', true);

$moodleroot = $argv[1] ?? '/var/www/html/moodle';
require($moodleroot . '/config.php');
require_once($moodleroot . '/blocks/myprogress/foundations-question-drafts.php');
require_once($moodleroot . '/blocks/myprogress/foundations-quiz-review.php');

$bank = <<<'QUESTIONS'
retired-night-shifts|assessment|diagnostics|inquiry|ch24|Inquiry: separating work schedule from sleep symptoms|C
A patient reports that insomnia began while working rotating night shifts. They now work days. Which question best clarifies whether the sleep complaint still follows changes in their schedule?
How many hours do you spend on screens each day?
Which part of the body feels tense when you wake?
How do your sleep onset and awakenings differ between workdays and days off now?
How many years did you work night shifts?
The past night shifts establish when the complaint started. The history still lacks a comparison under the current schedule.
Comparing sleep onset and awakenings on workdays and days off shows whether timing still varies with current routines.
Screen use could be a separate contributor. Total screen time does not compare sleep across the current schedule.
Muscle tension adds a symptom but gives little information about when the sleep difficulties occur.
This compares the same sleep features across two relevant parts of the current week.
The duration of earlier shift work gives background without describing the current relationship.
Un paciente refiere que el insomnio comenzó cuando trabajaba en turnos nocturnos rotativos. Ahora trabaja de día. ¿Qué pregunta aclara mejor si el problema de sueño todavía varía con su horario?
¿Cuántas horas al día pasa frente a pantallas?
¿Qué parte del cuerpo siente tensa al despertarse?
¿Qué diferencias nota ahora al conciliar el sueño y al despertarse entre los días de trabajo y los días libres?
¿Cuántos años trabajó en turnos nocturnos?
Los turnos nocturnos ayudan a ubicar el inicio del problema. Todavía falta comparar cómo duerme con su horario actual.
Comparar la conciliación del sueño y los despertares en días de trabajo y días libres permite ver si aún varían con la rutina.
El uso de pantallas podría contribuir por separado. El tiempo total de pantalla no compara el sueño según el horario actual.
La tensión muscular aporta otro síntoma, pero aclara poco cuándo aparecen los problemas de sueño.
Compara las mismas características del sueño en dos partes pertinentes de la semana actual.
La duración del trabajo nocturno aporta antecedentes sin aclarar la relación actual.

exterior-damp-local|differentiation|pathogens|externaletiology||External Dampness: recognizing heaviness and lingering stiffness|B
After several days working in a damp greenhouse, a patient develops heavy limbs and lingering joint stiffness. There is little sweating and no prominent sensation of heat or thirst. Which external pathogenic factor best explains the dominant qualities?
Wind
Dampness
Dryness
Summer-Heat
Prolonged damp exposure is relevant because the symptoms include both heaviness and a lingering course.
In traditional pattern differentiation, heaviness and persistence favor Dampness over rapid change, dryness, or heat signs.
Wind is more strongly suggested by symptoms that change rapidly or migrate.
Dampness accounts for heavy limbs, persistent stiffness, and the exposure history.
Dryness would more readily explain parched mucosa or other signs of reduced moisture.
Summer-Heat would usually bring more conspicuous heat, thirst, or sweating.
Tras varios días de trabajo en un invernadero húmedo, un paciente presenta pesadez en las extremidades y rigidez articular persistente. Apenas suda y no refiere calor ni sed destacados. ¿Qué factor patógeno externo explica mejor las características dominantes?
Viento
Humedad
Sequedad
Calor de Verano
La exposición prolongada a un ambiente húmedo cobra importancia porque hay pesadez y los síntomas persisten.
En la diferenciación tradicional, la pesadez y la persistencia favorecen Humedad frente a cambios rápidos, sequedad o signos de calor.
El Viento se asocia más con síntomas que cambian rápidamente o migran.
La Humedad explica la pesadez, la rigidez persistente y el antecedente de exposición.
La Sequedad explicaría mejor mucosas resecas u otros signos de falta de humedad.
El Calor de Verano suele acompañarse de calor, sed o sudoración más marcados.

internal-anger-shaoyang|differentiation|pathogens|internaletiology||Internal etiology: Liver Qi constraint linked to frustration|D
A patient repeatedly develops frequent sighing and distention under the ribs during periods of frustration. The symptoms settle when the conflict resolves. There is no alternating fever and chills. Which internal mechanism best fits this course?
Fear causing Kidney Qi to descend
Pensiveness knotting Spleen Qi
Anger causing Liver Fire to flare
Frustration constraining the movement of Liver Qi
The symptoms recur with emotional frustration, and sighing and distention suggest impaired movement of Qi.
Resolution as the conflict settles favors reversible constraint. The case supplies few signs of Fire.
Fear-related descent would be better supported by lower-body symptoms triggered by fear.
Rumination affecting the Spleen would more readily explain changes in appetite or digestion.
A Fire presentation would be better supported by findings such as red eyes, marked heat or a bitter taste.
The emotional timing and fluctuating rib-side distention fit Liver Qi constraint.
Un paciente suspira con frecuencia y siente distensión bajo las costillas en períodos de frustración. Los síntomas ceden al resolverse el conflicto. No alternan fiebre y escalofríos. ¿Qué mecanismo interno encaja mejor con esta evolución?
El miedo hace descender el Qi de Riñón.
La preocupación anuda el Qi de Bazo.
La ira provoca el ascenso del Fuego de Hígado.
La frustración restringe la circulación del Qi de Hígado.
Los síntomas reaparecen con la frustración. Los suspiros y la distensión sugieren dificultad en la circulación del Qi.
Que cedan al resolverse el conflicto apoya una restricción reversible. El caso aporta pocos signos de Fuego.
El descenso debido al miedo se sustentaría mejor con síntomas en la parte inferior del cuerpo desencadenados por miedo.
La preocupación que afecta al Bazo explicaría mejor cambios en el apetito o la digestión.
El Fuego se sustentaría mejor con ojos rojos, sensación marcada de calor o sabor amargo.
La relación con la frustración y la distensión costal fluctuante concuerdan con restricción del Qi de Hígado.

overwork-no-recovery|differentiation|pathogens|otheretiology||Other causes: prolonged exertion with inadequate recovery|A
A caregiver has spent months doing heavy lifting with very little rest. Weakness and fatigue gradually increase after exertion and improve on lighter days. Which etiological factor best explains the timeline in traditional medicine?
Prolonged overexertion consuming Qi
Sudden fright scattering Qi
External Cold constricting the channels
Irregular meals producing acute food retention
The onset is gradual and tracks the accumulated physical workload.
Improvement on lighter days links the symptoms to inadequate recovery and supports depletion from overexertion.
Repeated exertion with scant recovery explains the progressive, activity-related fatigue.
Fright would require a triggering event and typically has a more abrupt onset.
External Cold would more readily explain cold-triggered tightness or pain.
Acute food retention would be linked to meals and digestive fullness.
Durante meses, una persona cuidadora ha levantado cargas pesadas con muy poco descanso. La debilidad y la fatiga aumentan gradualmente tras el esfuerzo y mejoran en días de menor carga. ¿Qué factor etiológico explica mejor la evolución según la medicina china?
El sobreesfuerzo prolongado consume el Qi.
Un susto repentino dispersa el Qi.
El Frío externo contrae los canales.
Las comidas irregulares producen retención aguda de alimentos.
El inicio es gradual y coincide con la carga física acumulada.
Mejorar en los días de menor esfuerzo vincula los síntomas con la recuperación insuficiente y apoya el desgaste por sobreesfuerzo.
El esfuerzo repetido con poco descanso explica la fatiga progresiva ligada a la actividad.
El susto requeriría un episodio desencadenante y suele tener un inicio más brusco.
El Frío externo explicaría mejor tensión o dolor desencadenados por el frío.
La retención aguda de alimentos se asociaría con las comidas y la plenitud digestiva.

lungs-clock|differentiation|terminology|organclock||Organ clock: locating the Lung time window|C
A symptom diary shows that the patient most often wakes coughing around 4 a.m. The clinician is mapping the timing using the traditional Chinese organ clock. Which channel window contains the recorded time?
Liver
Large Intestine
Lung
Stomach
The time to map is 4 a.m. The exercise asks for its position in the traditional sequence.
The Lung window is 3–5 a.m. Timing can guide questioning alongside other findings.
The Liver window is 1–3 a.m.
The Large Intestine window is 5–7 a.m.
Four a.m. falls inside the Lung window.
The Stomach window is 7–9 a.m.
En un diario, un paciente anota que casi siempre se despierta tosiendo hacia las 4 a. m. El profesional quiere ubicar esa hora en el reloj tradicional de órganos. ¿A qué canal corresponde?
Hígado
Intestino Grueso
Pulmón
Estómago
La hora que hay que ubicar son las 4 a. m. La pregunta pide su posición en la secuencia tradicional.
El horario de Pulmón abarca de 3 a 5 a. m. El horario puede orientar la entrevista junto con otros hallazgos.
El horario de Hígado abarca de 1 a 3 a. m.
El horario de Intestino Grueso abarca de 5 a 7 a. m.
Las 4 a. m. caen dentro del horario de Pulmón.
El horario de Estómago abarca de 7 a 9 a. m.

yin-yang-dual-loss|differentiation|yinyangpatterns|yinyang||Yin and Yang: deficiency signs on both sides|D
A patient has longstanding cold feet, clear abundant urine and fatigue. Over time, persistent dryness and night sweating have also developed. Reassessment supports both sets of findings without strong excess signs. Which Yin–Yang description fits the full picture?
Yang deficiency alone
Yin deficiency alone
Simultaneous excess of Yin and Yang
Concurrent deficiency of Yin and Yang
Cold feet and clear abundant urine fit weak warming and transformation, while dryness and night sweating fit reduced Yin nourishment.
Neither cluster explains the entire course by itself. Their coexistence with deficiency features supports a combined deficiency.
Yang deficiency explains the cold cluster but leaves the dryness and night sweating unexplained.
Yin deficiency explains the dry, nocturnal cluster but misses the longstanding signs of reduced warming.
The fatigue and reduced functions favor depletion rather than simultaneous excess.
Concurrent deficiency accounts for evidence of impaired warming and reduced Yin nourishment.
Un paciente presenta desde hace tiempo pies fríos, orina clara y abundante y fatiga. Con el tiempo se suman sequedad persistente y sudoración nocturna. La reevaluación confirma ambos grupos de hallazgos sin signos claros de exceso. ¿Qué descripción de Yin y Yang explica el conjunto?
Deficiencia aislada de Yang
Deficiencia aislada de Yin
Exceso simultáneo de Yin y Yang
Deficiencia conjunta de Yin y Yang
Los pies fríos y la orina clara y abundante sugieren menor calentamiento y transformación. La sequedad y el sudor nocturno sugieren menor nutrición por el Yin.
Cada grupo explica solo parte de la evolución. Su coexistencia con signos de insuficiencia apoya una deficiencia conjunta.
La deficiencia de Yang explica el grupo de frío, pero deja sin explicar la sequedad y el sudor nocturno.
La deficiencia de Yin explica la sequedad y los síntomas nocturnos, pero omite los signos persistentes de menor calentamiento.
La fatiga y la reducción de funciones favorecen el desgaste frente a un exceso simultáneo.
La deficiencia conjunta explica tanto el calentamiento insuficiente como la menor nutrición por el Yin.

earth-water-control|differentiation|fiveelementspatterns|fiveelements||Five Elements: weak Earth fails to control Water|B
In a Five Elements case, weak appetite and loose stools attributed to Spleen Qi deficiency precede gradual fluid accumulation. Which relationship best describes the mechanism in this model?
Water overacts on Fire.
Earth fails to control Water.
Wood fails to generate Fire.
Metal insults Earth.
The case places poor Spleen function first. The Spleen corresponds to Earth.
In the controlling cycle Earth restrains Water. Fluid accumulation following weak Earth illustrates insufficient control.
Water controlling Fire is a different relationship and does not start with the Spleen.
Weak Earth followed by Water accumulation matches the sequence and the controlling relationship.
Wood generates Fire, but that sequence does not explain the Earth-to-Water development given here.
Insulting goes against the normal controlling cycle. The case gives no initiating Metal disturbance.
En un caso de Cinco Elementos, la falta de apetito y las heces sueltas atribuidas a deficiencia del Qi de Bazo preceden a una acumulación gradual de líquidos. ¿Qué relación describe mejor el mecanismo en este modelo?
El Agua sobredomina al Fuego.
La Tierra no controla adecuadamente el Agua.
La Madera no genera el Fuego.
El Metal contradomina a la Tierra.
El caso sitúa primero la debilidad del Bazo, que corresponde a la Tierra.
En el ciclo de control, la Tierra regula al Agua. La acumulación de líquidos posterior a la debilidad de Tierra ilustra un control insuficiente.
El control del Fuego por el Agua es una relación distinta y no empieza con el Bazo.
La debilidad de Tierra seguida de acumulación de Agua coincide con la secuencia y con el ciclo de control.
La Madera genera Fuego, pero esa secuencia no explica la evolución de Tierra a Agua descrita aquí.
La contradominancia va en sentido inverso al control habitual. El caso no indica una alteración inicial de Metal.

interior-cold-excess-onset|differentiation|eightprinciples|eightprinciples|ch30|Eight Principles: abrupt Interior Full Cold|A
After prolonged cold exposure, a patient develops abrupt, severe cramping in the abdomen. The pain improves with warmth and worsens with pressure. The patient had normal digestion before the episode. Which Eight Principles description best fits?
Interior Full Cold
Interior Empty Cold
Exterior Full Cold
Interior Full Heat
Deep abdominal symptoms without an exterior symptom cluster locate the presentation in the Interior. Relief with warmth supports Cold.
Sudden, strong pain aggravated by pressure favors Full Cold over a chronic Empty Cold presentation.
This classification accounts for the location, thermal response, and response to pressure.
Empty Cold is more consistent with chronic weakness and pain eased by gentle pressure.
Exterior Cold would be better supported by surface symptoms such as aversion to cold with generalized aches.
Full Heat would be better supported by heat signs or by pain relieved with cooling.
Tras una exposición prolongada al frío, un paciente presenta dolor abdominal cólico intenso y súbito. Mejora con calor y empeora con la presión. Antes del episodio su digestión era normal. ¿Qué clasificación de los Ocho Principios encaja mejor?
Frío Pleno Interior
Frío por Deficiencia Interior
Frío Pleno Exterior
Calor Pleno Interior
El dolor abdominal profundo sin un conjunto de síntomas de superficie sitúa el cuadro en el Interior. El alivio con calor apoya Frío.
El dolor intenso, súbito y agravado por la presión favorece Frío Pleno frente a un cuadro crónico de Frío por Deficiencia.
Esta clasificación explica la localización, la respuesta al calor y la respuesta a la presión.
El Frío por Deficiencia concuerda más con debilidad crónica y dolor que cede con presión suave.
El Frío Exterior se apoyaría en signos de superficie como aversión al frío y dolores corporales generalizados.
El Calor Pleno se sustentaría mejor con signos de calor o dolor que mejora al enfriar.

blood-containment-vs-stasis|differentiation|vitalpatterns|vitals||Qi and Blood: failure to contain Blood|C
In a pattern-differentiation exercise, a patient has recurrent pale menstrual bleeding, easy bruising, exertional fatigue and loose stools. Which Qi–Blood relationship best links the bleeding to the other findings?
Blood stasis obstructs the movement of Qi.
Qi stagnation transforms into Fire.
Deficient Qi fails to contain Blood.
Blood deficiency gives rise to internal Wind.
Pale recurrent bleeding with fatigue and loose stools suggests a deficiency background.
Bleeding and easy bruising suggest impaired containment. Qi deficiency can account for both poor containment and fatigue.
Stasis is better supported by fixed pain, dark bleeding with clots or a purple tongue.
Fire-related bleeding would be better supported by heat signs and often brighter red blood.
Loss of Qi's containing function connects the bleeding with the deficiency signs.
Internal Wind would more readily explain tremor or spasm than recurrent bleeding.
En un ejercicio de diferenciación, una paciente presenta sangrado menstrual recurrente y pálido, facilidad para desarrollar hematomas, fatiga con el esfuerzo y heces sueltas. ¿Qué relación entre Qi y Sangre vincula mejor el sangrado con los demás hallazgos?
El Estasis de Sangre obstaculiza la circulación del Qi.
El Estancamiento de Qi se transforma en Fuego.
El Qi deficiente no contiene la Sangre.
La deficiencia de Sangre genera Viento interno.
El sangrado recurrente y pálido, junto con fatiga y heces sueltas, sugiere un trasfondo de deficiencia.
El sangrado y los hematomas sugieren que falla la contención. La deficiencia de Qi explica tanto esa falla como la fatiga.
El Estasis se apoyaría mejor en dolor fijo, sangrado oscuro con coágulos o lengua violácea.
El sangrado por Fuego se sustentaría mejor con signos de calor y a menudo con sangre de rojo más vivo.
La pérdida de la función de contención del Qi vincula el sangrado con los signos de deficiencia.
El Viento interno explicaría mejor temblores o espasmos que sangrados recurrentes.

jin-ye-selectivity|differentiation|vitalpatterns|vitals||Body fluids: functions of Jin and Ye|D
A Foundations student compares two fluid functions: moistening the skin and supporting lubrication within the joints. Which pairing correctly distinguishes Jin and Ye in this model?
Ye moistens the skin, and Jin lubricates the joints.
Jin is chiefly responsible for both functions.
Ye is chiefly responsible for both functions.
Jin moistens the skin, and Ye lubricates the joints.
The comparison is between a superficial site and a deeper structure.
The lighter, more mobile Jin moistens the surface. The denser Ye serves deeper structures such as the joints.
This reverses the superficial and deeper roles.
Jin explains surface moisture, while joint lubrication illustrates the deeper function of Ye.
Ye explains the deeper function, while ordinary surface moistening illustrates Jin.
The pairing follows the distinction between lighter surface fluids and denser fluids that nourish deeper structures.
Un estudiante de Foundations compara dos funciones de los líquidos corporales: humedecer la piel y lubricar las articulaciones. ¿Qué par distingue correctamente Jin y Ye en este modelo?
Ye humedece la piel y Jin lubrica las articulaciones.
Jin se encarga principalmente de ambas funciones.
Ye se encarga principalmente de ambas funciones.
Jin humedece la piel y Ye lubrica las articulaciones.
La comparación distingue un sitio superficial y una estructura profunda.
Jin, más ligero y móvil, humedece la superficie. Ye, más denso, se distribuye a estructuras profundas como las articulaciones.
Esta opción invierte las funciones superficial y profunda.
Jin explica la humedad superficial y la lubricación articular ilustra la función más profunda de Ye.
Ye explica la función profunda y la humedad habitual de la superficie ilustra la de Jin.
Este par sigue la distinción entre líquidos ligeros de superficie y líquidos más densos que nutren estructuras profundas.

sanjiao-upper-fluid|differentiation|sixstages|tripleburner||Triple Burner: failure to disperse fluids in the Upper Burner|B
A study case asks which Burner function is most directly affected when the Lung fails to distribute fluids to the skin. The case specifies that digestion and urination remain normal. Which function is impaired?
Middle Burner transformation of food and drink
Upper Burner dispersal of fluids
Lower Burner separation and excretion of fluids
Middle Burner descent of Stomach Qi
The impaired movement is from the Lung toward the surface. Digestion and excretion are preserved in the vignette.
Dispersal to the skin belongs to the Upper Burner in the traditional model.
This is a Middle Burner function and would be implicated by digestive findings.
This locates the Lung's deficient dispersal to the surface in the Upper Burner.
Lower Burner impairment would more directly affect separation and excretion, which the case does not show.
Impaired Stomach descent would suggest upward digestive symptoms such as belching or nausea.
En un caso de estudio, el Pulmón no distribuye bien los líquidos hacia la piel. La digestión y la micción se mantienen normales. ¿Cuál es la función del Triple Calentador afectada de manera más directa?
Transformación de alimentos y bebidas en el Calentador Medio
Dispersión de líquidos en el Calentador Superior
Separación y excreción de líquidos en el Calentador Inferior
Descenso del Qi de Estómago en el Calentador Medio
El movimiento alterado va del Pulmón a la superficie. La digestión y la excreción se conservan.
La dispersión hasta la piel corresponde al Calentador Superior en el modelo tradicional.
Es una función del Calentador Medio que se vería implicada si hubiera hallazgos digestivos.
Ubica en el Calentador Superior la dispersión insuficiente del Pulmón hacia la superficie.
Una alteración del Calentador Inferior afectaría directamente la separación y la eliminación, cosa que el caso no muestra.
El descenso alterado del Estómago sugeriría síntomas digestivos ascendentes como eructos o náuseas.

blood-level-bleeding|differentiation|sixstages|fourlevels||Four Levels: identifying entry into the Blood level|C
In a warm-disease case, fever that is worse at night is followed by new bleeding and dark purple skin spots. The earlier presentation already involved the Nutritive level. Which change most strongly marks further progression?
The fever occurring at night
The persistence of irritability
The onset of bleeding with purple spots
The absence of sweating at the onset
Night fever can already occur at the Nutritive level, so it is a weak marker of further entry by itself.
Bleeding and purple spots indicate disturbance of Blood and support progression to the Blood level in this framework.
Night fever already belongs to the earlier cluster.
Irritability can occur at more than one level and does not establish the deeper transition.
New bleeding and purpura are the discriminating changes in the Blood-level direction.
Early sweating patterns describe the onset and do not explain the new bleeding.
En un caso de enfermedad por Calor, tras una fiebre que empeora de noche aparecen sangrado y manchas cutáneas de color púrpura oscuro. El cuadro ya afectaba el Nivel Nutritivo. ¿Qué cambio indica con mayor claridad una progresión más profunda?
La fiebre nocturna
La persistencia de la irritabilidad
La aparición de sangrado con manchas púrpuras
La ausencia de sudoración al inicio
La fiebre nocturna ya puede aparecer en el Nivel Nutritivo y por sí sola aporta poco para detectar mayor penetración.
El sangrado y las manchas púrpuras indican afectación de la Sangre y apoyan el paso al Nivel de la Sangre en este marco.
La fiebre nocturna ya formaba parte del cuadro anterior.
La irritabilidad puede aparecer en varios niveles y no confirma el cambio.
El sangrado y la púrpura recién aparecidos son los hallazgos que apuntan al Nivel de la Sangre.
La sudoración al inicio describe la fase temprana y no explica el sangrado nuevo.

taiyin-absent-thirst|differentiation|sixstages|sixstages||Six Stages: Taiyin digestive Cold|A
A Six Stages case emphasizes abdominal fullness, poor appetite and loose stools without thirst. There is no pronounced coldness of the limbs or desire to sleep. Which stage is best supported?
Taiyin
Shaoyin
Shaoyang
Yangming
Fullness, reduced appetite and loose stools cluster around impaired digestive transformation, with absent thirst supporting Cold.
The prominence of digestive symptoms favors Taiyin. The case lacks deeper Shaoyin signs such as marked somnolence and cold extremities.
Taiyin accounts for the digestive Cold features and lack of thirst.
Shaoyin Cold is better supported by deep systemic decline, marked sleepiness or very cold extremities.
Shaoyang is characterized by a pivot presentation such as alternating chills and fever.
Yangming commonly involves pronounced Heat or dry stools and abdominal fullness from accumulation.
Un caso de Seis Etapas destaca plenitud abdominal, poco apetito y heces sueltas sin sed. No hay extremidades marcadamente frías ni tendencia al sueño. ¿Qué etapa se sustenta mejor?
Taiyin
Shaoyin
Shaoyang
Yangming
La plenitud, el poco apetito y las heces sueltas apuntan a dificultad de transformación digestiva. La falta de sed apoya Frío.
El predominio digestivo favorece Taiyin. Faltan signos más profundos de Shaoyin como somnolencia marcada o extremidades muy frías.
Taiyin explica los signos de Frío digestivo y la ausencia de sed.
El Frío de Shaoyin se sustenta mejor con deterioro general profundo, somnolencia marcada o extremidades muy frías.
Shaoyang se caracteriza por una alteración de la bisagra, como la alternancia de escalofríos y fiebre.
Yangming suele presentar Calor notable o heces secas con plenitud abdominal por acumulación.

lateral-leg-and-fourth-toe|differentiation|channels|channels||Channels: lateral leg pathway to the fourth toe|C
During a channel-mapping exercise, a line of discomfort runs along the lateral lower leg, passes in front of the lateral malleolus, and reaches the fourth toe. Which primary channel best matches this full route?
Bladder
Stomach
Gallbladder
Liver
The lateral leg location narrows the choices. The malleolus relationship and the toe endpoint help distinguish the nearby channels.
The Gallbladder primary channel passes in front of the lateral malleolus and reaches the fourth toe.
The Bladder channel follows the posterior leg and heads toward the fifth toe.
The Stomach channel runs more anteriorly and its main foot branch reaches the second toe.
The lateral route and fourth toe endpoint both fit the Gallbladder pathway.
The Liver channel starts at the great toe and follows a medial leg route.
En un ejercicio de trayectos, una molestia recorre el lado externo de la pierna, pasa por delante del maléolo lateral y llega al cuarto dedo del pie. ¿Qué canal principal concuerda mejor con todo el recorrido?
Vejiga
Estómago
Vesícula Biliar
Hígado
La localización lateral reduce las opciones. La relación con el maléolo y el dedo al que llega distingue los canales vecinos.
El canal principal de Vesícula Biliar pasa por delante del maléolo lateral y llega al cuarto dedo.
Vejiga recorre la parte posterior de la pierna y se dirige al quinto dedo.
Estómago sigue un trayecto más anterior y su rama principal del pie llega al segundo dedo.
Tanto el recorrido lateral como el cuarto dedo concuerdan con Vesícula Biliar.
Hígado empieza en el dedo gordo y sigue un trayecto medial por la pierna.

du-posterior-midline|differentiation|extraordinarypatterns|channels||Extraordinary channels: posterior midline distribution|D
A channel diagram traces a route up the midline over the spine to the head. Which extraordinary vessel best matches that route?
Ren Mai
Dai Mai
Chong Mai
Du Mai
The two anatomical markers are a posterior midline route along the spine and continuation onto the head.
The principal exterior course of Du Mai follows that pattern. The other named vessels are associated with different routes.
Ren Mai follows the anterior midline.
Dai Mai encircles the waist.
Chong Mai has several branches, including an abdominal route. A line up the spinal midline to the head identifies Du Mai more specifically.
Du Mai ascends the spinal midline and continues to the head.
Un diagrama muestra un trayecto que asciende por la línea media sobre la columna y llega a la cabeza. ¿Qué vaso extraordinario corresponde mejor a ese trayecto?
Ren Mai
Dai Mai
Chong Mai
Du Mai
Las dos referencias anatómicas son la línea media posterior sobre la columna y su continuación hacia la cabeza.
El trayecto externo principal de Du Mai sigue ese patrón. Los demás vasos se asocian con recorridos diferentes.
Ren Mai sigue la línea media anterior.
Dai Mai rodea la cintura.
Chong Mai tiene varias ramas, incluida una abdominal. El ascenso por la línea media sobre la columna hasta la cabeza identifica con mayor precisión a Du Mai.
Du Mai asciende por la línea media de la columna y continúa hacia la cabeza.

small-intestine-separation|differentiation|zangfupatterns|zangfu||Zang Fu: separating clear from turbid after reception|A
In a Zang Fu exercise, the Stomach receives and ripens food normally. The next step that distinguishes usable material from waste is impaired. Which organ function is most directly involved?
Small Intestine separation of the clear from the turbid
Spleen raising of clear Qi
Large Intestine transport of stools
Bladder transformation and excretion of urine
The Stomach's initial receiving and ripening are intact. The question concerns separation of material after that step.
In the traditional sequence, the Small Intestine is assigned this separation of clear and turbid material.
This is the separation function directly downstream of the Stomach in the vignette.
The Spleen raises clear Qi. The question focuses on the preceding distinction between usable material and waste.
Large Intestine transport concerns the further handling of waste.
The Bladder concerns transformation and urinary excretion after fluid separation.
En un ejercicio de Zang Fu, el Estómago recibe y madura normalmente los alimentos. Está alterado el paso siguiente, en el que se separa lo aprovechable de los residuos. ¿Qué función orgánica se relaciona más directamente?
Separar lo claro de lo turbio en el Intestino Delgado
Elevar el Qi claro mediante el Bazo
Transportar las heces mediante el Intestino Grueso
Transformar y excretar la orina mediante la Vejiga
La recepción y la maduración iniciales en el Estómago se conservan. La pregunta se centra en la separación posterior.
En la secuencia tradicional, al Intestino Delgado se le atribuye separar lo claro de lo turbio.
Es la función de separación que sigue directamente a la del Estómago en el caso.
El Bazo eleva el Qi claro. La pregunta se refiere a la distinción previa entre lo aprovechable y los residuos.
El transporte por el Intestino Grueso se ocupa de la etapa posterior de manejo de los residuos.
La Vejiga se ocupa de la transformación y la excreción urinaria posteriores a la separación de los líquidos.

kidney-inhalation-effort|differentiation|zangfupatterns|zangfu||Zang Fu: distinguishing the Kidney's grasping of Qi|B
In a traditional pattern exercise, chronic breathlessness is most evident when the patient tries to draw a deep breath. Exertion aggravates it, and the patient also reports longstanding weakness of the lumbar region and knees. Which dysfunction best links these findings?
Lung fails to disseminate Defensive Qi.
Kidney fails to grasp Qi.
Stomach Qi rebels upward.
Heart Blood fails to nourish the Shen.
The difficulty is most prominent with inhalation, and the lower-back and knee symptoms point toward the Kidney in the model.
The Kidney's grasping of Qi specifically supports drawing the breath inward.
Poor dissemination would better account for surface defense symptoms or disturbed sweating.
This connects difficulty drawing in the breath with the supporting Kidney signs.
Rebellious Stomach Qi would better explain nausea, belching or vomiting.
Insufficient Heart Blood nourishing the Shen would better explain palpitations with sleep or memory symptoms.
En un ejercicio de diferenciación tradicional, la falta de aire crónica se nota sobre todo al intentar inspirar profundamente. El esfuerzo la agrava y el paciente refiere debilidad lumbar y de rodillas desde hace tiempo. ¿Qué alteración vincula mejor estos hallazgos?
El Pulmón no difunde el Qi Defensivo.
El Riñón no capta el Qi.
El Qi de Estómago asciende a contracorriente.
La Sangre de Corazón no nutre el Shen.
La dificultad predomina al inspirar. Los síntomas lumbares y de rodillas orientan hacia el Riñón en este modelo.
La captación del Qi por el Riñón ayuda específicamente a llevar la respiración hacia dentro.
Una difusión deficiente explicaría mejor problemas de defensa superficial o alteraciones del sudor.
Vincula la dificultad para inspirar con los hallazgos que apoyan la participación del Riñón.
El ascenso a contracorriente del Qi de Estómago explicaría mejor náuseas, eructos o vómitos.
La insuficiencia de Sangre de Corazón para nutrir el Shen explicaría mejor palpitaciones junto con problemas de sueño o memoria.

damp-heat-bladder-vs-stomach|differentiation|zangfupatterns|zangfu||Zang Fu: Damp-Heat localized to the Bladder|A
After medical evaluation, a Foundations vignette asks for the traditional pattern in a patient with scant, dark urine, burning urination and heaviness in the lower abdomen. Which pattern best accounts for all three findings?
Damp-Heat in the Bladder
Kidney Yang deficiency
Lung Dryness
Stomach Fire
Burning with dark urine supports Heat. Lower-abdominal heaviness adds a Dampness clue.
The urinary focus localizes the combined Damp-Heat findings to the Bladder in the traditional model.
This pattern links the burning, dark urine and lower heaviness at the symptomatic site.
Kidney Yang deficiency is more consistent with Cold and clear, often abundant urine.
Lung Dryness would be better supported by a dry cough or dryness of the nose and throat.
Stomach Fire would be better supported by signs such as strong hunger, gum symptoms or epigastric burning.
Tras una evaluación médica, un caso de Foundations pide identificar el patrón tradicional de un paciente con orina escasa y oscura, ardor al orinar y pesadez en el bajo vientre. ¿Qué patrón explica mejor los tres hallazgos?
Humedad-Calor en Vejiga
Deficiencia de Yang de Riñón
Sequedad de Pulmón
Fuego de Estómago
El ardor con orina oscura apoya Calor. La pesadez en el bajo vientre aporta un indicio de Humedad.
El predominio urinario localiza el conjunto de Humedad-Calor en la Vejiga dentro del modelo tradicional.
Este patrón vincula el ardor, la orina oscura y la pesadez en la zona sintomática.
La deficiencia de Yang de Riñón concuerda más con Frío y orina clara, a menudo abundante.
La Sequedad de Pulmón se sustentaría mejor con tos seca o sequedad de nariz y garganta.
El Fuego de Estómago se apoyaría en hambre intensa, molestias en las encías o ardor epigástrico.

priority-patient-functional-goal|planning|strategies|priorities|ch69|Priorities: define a functional goal first|B
A patient has stable chronic neck discomfort and difficulty turning the head during ordinary conversations. Several concerns could be addressed, but the patient wants easier head turning first. Which first objective best supports an individualized plan?
Reduce general stress before discussing neck function.
Record current comfortable head rotation and agree on a task to reassess.
Set the main objective as normalizing tongue appearance.
Target a clinician-selected pain score before asking about daily tasks.
The patient identified a specific functional limitation as the immediate priority.
A baseline and agreed task give the plan a measurable outcome tied to that priority.
Stress can be discussed, but the case gives no reason to put it first.
This respects the patient's priority and makes follow-up measurable.
Tongue appearance is an assessment finding with no direct tie to the requested function.
A pain score can supplement follow-up, but it does not measure the head-turning goal.
Un paciente tiene molestias cervicales crónicas estables y dificultad para girar la cabeza durante conversaciones cotidianas. Hay varios problemas que podrían abordarse, pero quiere primero girar la cabeza con mayor facilidad. ¿Qué objetivo inicial favorece un plan individualizado?
Reducir el estrés general antes de hablar de la función cervical.
Registrar la rotación cómoda actual y acordar una tarea para reevaluarla.
Fijar como objetivo principal normalizar el aspecto de la lengua.
Centrarse en una puntuación de dolor elegida por el profesional antes de preguntar por las tareas diarias.
El paciente identificó una limitación funcional concreta como prioridad inmediata.
Un valor inicial y una tarea acordada permiten medir un resultado vinculado a esa prioridad.
Se puede hablar del estrés, pero el caso no ofrece motivos para atenderlo primero.
Respeta la prioridad del paciente y permite medir el progreso.
El aspecto de la lengua es un dato de evaluación sin relación directa con la función que quiere recuperar.
La puntuación del dolor puede complementar el seguimiento, pero no mide la facilidad para girar la cabeza.

priority-stabilize-benefit|planning|strategies|priorities|ch69|Priorities: sequence care around readiness|D
A patient in stable follow-up brings two goals: resume recreational exercise and stop waking repeatedly from discomfort. Bedtime discomfort is the patient's current priority and is limiting daytime recovery. Which initial plan best aligns with these goals?
Advance exercise first and address sleep after reaching the previous exercise level.
Give both goals the same intensity of intervention from the first visit.
Defer setting priorities until the patient gives up one of the goals.
Address bedtime discomfort first, track awakenings, and agree when to revisit exercise.
The patient has identified sleep disruption as an obstacle to recovery and a priority.
Sequencing an initial goal and scheduling a reassessment preserves the longer-term exercise goal.
This puts the longer-term exercise goal ahead of the obstacle the patient identified.
Equal emphasis ignores the stated priority and may make the initial plan harder to follow.
Both goals can be retained while their order is agreed.
This plan identifies a first step, a measure of response and a time to reconsider the second goal.
En un seguimiento estable, un paciente plantea dos metas: volver a hacer ejercicio recreativo y dejar de despertarse repetidamente por las molestias. La molestia al acostarse es su prioridad actual y limita la recuperación durante el día. ¿Qué plan inicial se ajusta mejor a ambas metas?
Intensificar primero el ejercicio y abordar el sueño al recuperar el nivel previo de actividad.
Dedicar la misma intensidad a ambas metas desde la primera visita.
Posponer la priorización hasta que el paciente renuncie a una de las metas.
Atender primero la molestia al acostarse, registrar los despertares y acordar cuándo retomar el objetivo de ejercicio.
El paciente identifica la alteración del sueño como obstáculo para recuperarse y como su prioridad.
Elegir un objetivo inicial y programar una reevaluación permite mantener la meta de ejercicio a más largo plazo.
Antecede la meta de ejercicio al obstáculo señalado por el paciente.
Darles el mismo peso ignora la prioridad expresada y puede dificultar el plan inicial.
Se pueden conservar ambas metas y acordar en qué orden se abordarán.
El plan identifica un primer paso, una medida de respuesta y un momento para retomar la segunda meta.

modify-flare-after-progression|planning|strategies|modifyplan|ch69|Plan adjustment: respond to delayed symptom aggravation|C
A patient with stable musculoskeletal symptoms tolerated a short home movement program. After doubling the repetitions, symptoms increase the next morning and settle on rest days. What is the best modification after reassessing for new concerns?
Keep the doubled repetitions because symptoms were mild during the activity.
Eliminate all movement until the patient reports no symptoms for a month.
Return to the previously tolerated dose and track both same-day and next-day responses.
Increase the repetitions again so the patient adapts more quickly.
The flare followed a defined increase in exercise and occurred the next morning.
Using the last tolerated dose and observing delayed symptoms tests whether the adjustment restores tolerability.
Low symptoms during movement miss the relevant next-day response.
The previously tolerated program provides a basis for a smaller adjustment.
This addresses the change that preceded the flare and measures delayed tolerance.
Another increase would add load before the response to the prior increase is understood.
Un paciente con síntomas musculoesqueléticos estables toleraba un programa breve de movimiento en casa. Al duplicar las repeticiones, los síntomas aumentan a la mañana siguiente y ceden en los días de descanso. Tras reevaluar si hay problemas nuevos, ¿qué ajuste conviene más?
Mantener el doble de repeticiones porque los síntomas fueron leves durante la actividad.
Suspender todo movimiento hasta que el paciente pase un mes sin síntomas.
Volver a la cantidad que toleraba y registrar la respuesta tanto ese día como al día siguiente.
Aumentar otra vez las repeticiones para acelerar la adaptación.
La exacerbación apareció a la mañana siguiente de un aumento concreto del ejercicio.
Volver a la cantidad tolerada y observar los síntomas tardíos permite saber si el ajuste mejora la tolerancia.
Los síntomas leves durante la actividad no reflejan la respuesta que apareció al día siguiente.
El programa ya tolerado permite un ajuste más pequeño.
Atiende el cambio anterior a la exacerbación y permite medir la tolerancia tardía.
Otro aumento añadiría carga antes de comprender la respuesta al cambio previo.

modify-new-pattern-evidence|planning|strategies|modifyplan|ch69|Plan adjustment: reassess when the pattern changes|A
A plan for a Cold presentation was based on cold-sensitive discomfort, comfort with warmth and a pale, moist tongue. At follow-up, the discomfort feels burning, warmth aggravates it, and the tongue is now red and dry. What should happen before the next treatment?
Pause the warming plan and reassess the changed findings and possible causes.
Intensify warming because the first pattern should determine the whole course.
Add a cooling approach while leaving the previous warming plan at the same intensity.
Keep the plan until the same number of visits has elapsed, then reassess.
Several findings have changed in the same direction, including the response to warmth.
Because the basis for the original warming plan has changed, the clinician should reassess before continuing or replacing it.
This uses the new findings to verify what approach, if any, is indicated.
The original classification cannot account for the opposing findings at this visit.
Combining opposing approaches before reassessment obscures which principles are appropriate.
A fixed calendar delays an adjustment once clinically relevant changes are evident.
Se inició un plan para un cuadro de Frío por molestias sensibles al frío, alivio con calor y lengua pálida y húmeda. En el seguimiento la molestia es ardiente, el calor la agrava y la lengua está roja y seca. ¿Qué conviene hacer antes del siguiente tratamiento?
Pausar el plan de calentamiento y reevaluar los hallazgos cambiantes y sus posibles causas.
Intensificar el calentamiento porque el patrón inicial debe regir todo el tratamiento.
Añadir un abordaje refrescante y mantener el calentamiento previo con la misma intensidad.
Mantener el plan hasta completar el número de visitas y reevaluar entonces.
Varios hallazgos cambiaron en la misma dirección, incluida la respuesta al calor.
Como cambió el fundamento del plan inicial, se requiere reevaluación antes de continuarlo o sustituirlo.
Usa los hallazgos nuevos para verificar si procede algún abordaje y cuál.
La clasificación inicial no explica los hallazgos opuestos de esta visita.
Combinar principios opuestos antes de reevaluar dificulta decidir qué abordaje se justifica.
Seguir un calendario fijo retrasa un ajuste ante cambios clínicamente pertinentes.

explain-stasis-terminology|planning|strategies|explainplan|ch69|Communication: explain Blood stasis and check understanding|B
A patient hears “Blood stasis” and asks, “Does that mean you found a clot?” In a routine visit without findings suggesting an urgent vascular problem, how should the clinician respond?
Confirm that the traditional term means a clot when pain is fixed.
Explain that the term describes a traditional pattern, then ask the patient to explain the distinction in their own words.
Avoid discussing the term and move straight to the follow-up date.
Tell the patient to read the visit note and ask if they have questions.
The patient has equated a traditional pattern name with a biomedical finding.
A plain-language distinction addresses that concern. Asking for an explanation in the patient's own words shows how they understood it.
Fixed pain can contribute to a traditional pattern and cannot establish a clot on its own.
This clarifies the term and directly checks how the patient understood the explanation.
Changing the topic leaves the patient's interpretation unresolved.
Reading the note and inviting questions may help but does not check the specific misunderstanding.
Un paciente escucha «Estasis de Sangre» y pregunta: «¿Eso quiere decir que encontró un coágulo?». En una consulta rutinaria sin hallazgos que sugieran una urgencia vascular, ¿cómo conviene responder?
Confirmar que el término tradicional significa que hay un coágulo si el dolor es fijo.
Explicar que el término describe un patrón de medicina china y pedir al paciente que explique la diferencia con sus palabras.
Evitar hablar del término y pasar directamente a la fecha del seguimiento.
Indicar al paciente que lea la nota de consulta y preguntar si tiene dudas.
El paciente ha equiparado el nombre de un patrón tradicional con un hallazgo biomédico.
Explicar la diferencia en lenguaje sencillo atiende la preocupación. Pedir al paciente que la explique con sus palabras permite comprobar cómo la entendió.
El dolor fijo puede contribuir a identificar un patrón tradicional. Por sí solo no confirma un coágulo.
Aclara el término y comprueba directamente cómo entendió el paciente la explicación.
Cambiar de tema deja sin resolver la interpretación del paciente.
Leer la nota e invitar a preguntar puede ayudar, pero no comprueba ese malentendido concreto.

explain-variability-plan|planning|strategies|explainplan|ch69|Communication: explain what would change the plan|D
A patient asks, “If my symptoms vary from day to day, how will we tell whether the plan is working?” Which explanation best makes the follow-up decision transparent?
If today is a good day, we can assume the plan has worked.
We will make the decision based mostly on whether your tongue looks different.
Keep a detailed record of everything you notice, and we can decide later which details matter.
We will track the activity you want to improve and how long relief lasts. At follow-up we will use that trend to decide if the plan needs changing.
The patient wants a way to interpret variable symptoms and understand how progress affects decisions.
Linking a consistent functional measure to duration of relief gives a trend to review together.
One good day may reflect ordinary variation and provides limited evidence of lasting progress.
Tongue findings can inform assessment but do not directly answer how well the patient functions across days.
Broad recording can be burdensome and leaves the criteria for changing the plan unclear.
The patient learns what to track and how those findings will guide a decision.
Un paciente pregunta: «Si mis síntomas cambian de un día a otro, ¿cómo sabremos si el plan funciona?». ¿Qué explicación aclara mejor cómo se decidirá en el seguimiento?
Si hoy es un buen día, podemos asumir que el plan ha funcionado.
Decidiremos principalmente según cambie el aspecto de la lengua.
Anote todo lo que observe y luego veremos qué detalles importan.
Registraremos la actividad que quiere mejorar y cuánto dura el alivio. En el seguimiento usaremos esa tendencia para decidir si el plan necesita ajustes.
El paciente quiere interpretar la variación de sus síntomas y entender cómo influirá el progreso en las decisiones.
Medir la misma actividad y la duración del alivio permite revisar juntos una tendencia.
Un buen día puede reflejar variación habitual y aporta poca evidencia de progreso sostenido.
Los hallazgos de lengua pueden aportar a la evaluación, pero no explican directamente cómo funciona el paciente a lo largo de varios días.
Pedir un registro tan amplio puede resultar pesado y deja poco claros los criterios para cambiar el plan.
El paciente entiende qué registrar y cómo se usarán los datos para decidir.

selfcare-seated-qigong|planning|prevention|selfcare||Self-care: choose a feasible Qi Gong routine|C
A patient wants to practice gentle Qi Gong but can reliably spare only five minutes during a seated work break. They can comfortably perform the seated movements demonstrated in clinic. Which home plan best supports regular practice?
Save the full standing routine for weekends and skip the workdays.
Practice the standing routine at twice the speed to fit it into five minutes.
Use the brief seated sequence during the regular break and review how it feels after one week.
Continue the full routine only on days when a longer break unexpectedly opens up.
The five-minute break is predictable, and the patient already tolerates the seated movements.
Matching length and posture to that opportunity makes the routine easier to repeat and gives an outcome to discuss.
Weekend sessions are possible but miss the regular opportunity the patient identified.
Speeding up a standing sequence changes both pace and posture without knowing whether it is suitable.
The plan fits the time and setting, and the review allows adjustment based on tolerance.
Relying on unexpected breaks makes regular practice less likely.
Un paciente quiere practicar Qi Gong suave, pero solo dispone de forma estable de cinco minutos durante un descanso sentado en el trabajo. Realiza cómodamente los movimientos sentados que practicó en consulta. ¿Qué plan favorece mejor una práctica regular?
Dejar la secuencia completa de pie para el fin de semana y omitirla los días de trabajo.
Hacer la secuencia de pie al doble de velocidad para terminar en cinco minutos.
Practicar la secuencia breve sentada durante el descanso habitual y revisar cómo le va tras una semana.
Hacer la secuencia completa solo cuando surja de forma imprevista un descanso más largo.
El descanso de cinco minutos es previsible y el paciente ya tolera los movimientos sentados.
Adaptar duración y postura a esa oportunidad facilita repetir la práctica y aporta un resultado que se puede revisar.
Una sesión de fin de semana podría hacerse, pero desaprovecha el momento habitual que identificó el paciente.
Acelerar una secuencia de pie cambia tanto el ritmo como la postura sin saber si conviene.
El plan encaja en el tiempo y el lugar. El seguimiento permite adaptarlo según la tolerancia.
Depender de descansos imprevistos dificulta la regularidad.

selfcare-dizziness-breath-hold|planning|prevention|selfcare||Self-care: adapt a breathing exercise that causes dizziness|A
A patient practices a breathing exercise at home and feels lightheaded when holding the breath. It resolves promptly on returning to normal breathing. Which self-care advice is most appropriate?
Stop the breath holds. If symptoms recur or persist, seek assessment before continuing the exercise.
Shorten the holds slightly and keep practicing through lightheadedness.
Extend the holds gradually to build tolerance to the sensation.
Switch to the same breath holds while standing instead of sitting.
The lightheadedness starts with a specific maneuver and resolves when that maneuver stops.
Remove the provoking maneuver. Recurrent or persistent symptoms merit assessment before restarting.
This responds to the identified trigger and gives the patient a clear threshold for seeking assessment.
Practicing through lightheadedness maintains the trigger.
Longer holds would increase exposure to the maneuver that brought on symptoms.
Changing posture leaves the trigger in place, and standing adds a fall risk if symptoms recur.
Un paciente practica en casa un ejercicio respiratorio y se marea al retener el aire. El mareo cede enseguida al volver a respirar con normalidad. ¿Qué consejo de autocuidado es más apropiado?
Suspender las retenciones. Si el mareo reaparece o persiste, buscar una evaluación antes de continuar el ejercicio.
Acortar un poco las retenciones y seguir practicando aunque se maree.
Prolongar las retenciones poco a poco para habituarse a la sensación.
Hacer las mismas retenciones de pie en lugar de sentado.
El mareo empieza con una maniobra concreta y cede al suspenderla.
Conviene retirar la maniobra desencadenante. Si los síntomas reaparecen o persisten, deben evaluarse antes de reiniciar el ejercicio.
Atiende el desencadenante identificado y aclara cuándo buscar una evaluación.
Practicar pese al mareo mantiene el desencadenante.
Las retenciones más largas aumentan la exposición a la maniobra que produjo síntomas.
El cambio de postura conserva el desencadenante. Estar de pie añade riesgo de caída si vuelve el mareo.

diet-dry-stool-moist-cooking|planning|nutrition|diet||Diet: choose a moist preparation for a dryness pattern|C
In a traditional dietetics exercise, a patient with hard, dry stools tolerates whole grains. Their usual breakfast is dry toast with no beverage. Which change best applies the principle of moistening while preserving a tolerable breakfast?
Switch to dry crackers and reduce the portion.
Add a strong warming spice to the dry toast.
Try a soft whole-grain porridge cooked in water and track tolerance and stool consistency.
Choose a heavily roasted grain snack and keep all fluids for later.
The target in the vignette is dryness, and the patient already tolerates whole grains.
A water-cooked soft preparation increases meal moisture while keeping a tolerated food group and providing a way to reassess.
Crackers keep the preparation dry and smaller portions do not address the stated target.
Warming spice does not provide moisture and could be a poor fit for dryness.
Porridge changes the relevant preparation feature and specifies what to monitor.
A heavily roasted snack maintains a dry preparation, even if fluids are taken later.
En un ejercicio de dietética tradicional, un paciente con heces duras y secas tolera los cereales integrales. Suele desayunar tostadas secas sin bebida. ¿Qué cambio aplica mejor el principio de humedecer y mantiene un desayuno tolerable?
Cambiar a galletas saladas secas y reducir la porción.
Añadir una especia muy calentadora a las tostadas secas.
Probar gachas suaves de cereal integral cocidas en agua y registrar la tolerancia y la consistencia de las heces.
Elegir un refrigerio de cereal muy tostado y dejar todos los líquidos para más tarde.
El objetivo del caso es atender la sequedad y el paciente ya tolera los cereales integrales.
Una preparación suave cocida en agua aumenta la humedad de la comida, conserva un alimento tolerado y permite reevaluar la respuesta.
Las galletas mantienen la preparación seca y reducir la porción no aborda el objetivo.
Una especia calentadora no aporta humedad y puede resultar poco adecuada para la sequedad.
Las gachas modifican la característica pertinente de la preparación y permiten observar la respuesta.
Un cereal muy tostado mantiene una preparación seca, aunque los líquidos se consuman más tarde.

diet-dampness-lighter-preparation|planning|nutrition|diet||Diet: reduce meal richness when heaviness follows|B
A patient reports heaviness and poor appetite after rich, fried dinners but tolerates similar portions of steamed meals. In a traditional diet counseling exercise focused on Dampness, which initial change best uses that history?
Keep the fried meals and add more oil at a different time of day.
Try simpler steamed dinners for several days and track heaviness and appetite.
Keep the usual preparation and add very pungent condiments to every dinner.
Cut the meal frequency in half before comparing cooking methods.
The portions are similar, while cooking method and meal richness differ with symptom tolerance.
A trial of the better-tolerated preparation addresses the observed trigger and can be evaluated at follow-up.
Keeping the triggering preparation gives little opportunity to assess the effect of cooking method.
This uses the patient's tolerance and defines what to observe.
Adding strong condiments makes a new change without addressing the reported trigger.
Changing meal frequency first confounds the comparison of meal preparations.
Un paciente refiere pesadez y poco apetito después de cenas fritas y grasosas, pero tolera porciones similares de comida al vapor. En un ejercicio de orientación dietética tradicional centrado en Humedad, ¿qué cambio inicial utiliza mejor ese antecedente?
Mantener las frituras y añadir más aceite a otra hora del día.
Probar cenas más sencillas al vapor durante varios días y registrar la pesadez y el apetito.
Mantener la preparación habitual y añadir condimentos muy picantes a todas las cenas.
Reducir a la mitad la frecuencia de las comidas antes de comparar preparaciones.
Las porciones son similares, mientras que la forma de preparación y la cantidad de grasa varían junto con la tolerancia.
Probar la preparación mejor tolerada atiende el desencadenante observado y permite evaluar el efecto en el seguimiento.
Mantener la preparación desencadenante dificulta evaluar el efecto de la forma de cocción.
Usa la tolerancia del paciente y define qué observar.
Añadir condimentos fuertes introduce un cambio sin abordar el desencadenante descrito.
Cambiar primero la frecuencia dificulta comparar las formas de preparación.

FQ-e3863657257ca4198a8c6e5f|planning|strategiesmatching|principles|ch69|Crossed-over needling: connect the method to its treatment aim|D
In a Foundations exercise on unilateral and bilateral needling, a practitioner selects unilateral crossed-over needling. Which treatment aim corresponds to this method in the source framework?
Tonify Qi while nourishing Blood and Yin.
Disperse Wind and release the Exterior.
Warm the channels and dispel Cold.
Promote the movement of Qi and Blood.
The cue is the use of unilateral crossed-over needling, a distinct choice from bilateral needling in this framework.
The source associates the crossed method with promoting movement of both Qi and Blood.
This is the combined aim paired with bilateral needling in the source.
Releasing the Exterior addresses an exterior pathogenic factor. The source pairing concerns movement of Qi and Blood.
Warming is used when Cold obstructs the channels. The technical choice alone does not establish Cold.
This preserves the source pairing between unilateral crossed-over needling and movement of Qi and Blood.
En un ejercicio de Foundations sobre punción unilateral y bilateral, el profesional elige la punción unilateral cruzada. ¿Qué objetivo corresponde a ese método en el marco de la pregunta original?
Tonificar el Qi y nutrir la Sangre y el Yin.
Dispersar el Viento y liberar el Exterior.
Calentar los canales y dispersar el Frío.
Favorecer la circulación del Qi y la Sangre.
La pista es la elección de punción unilateral cruzada, que se distingue de la punción bilateral en este marco.
El material asocia el método cruzado con movilizar tanto el Qi como la Sangre.
Es el objetivo combinado que el material vincula con la punción bilateral.
Liberar el Exterior se dirige a un factor patógeno externo. El par del material se refiere a movilizar el Qi y la Sangre.
El calentamiento se emplea cuando el Frío obstruye los canales. La técnica por sí sola no establece que haya Frío.
Conserva la relación original entre punción unilateral cruzada y movilización del Qi y la Sangre.
QUESTIONS;

$examnumber = 4;
$directory = $CFG->dataroot . '/foundations-question-drafts';
$route = $CFG->wwwroot . '/blocks/myprogress/admin-foundations-question-bank.php?lang=en&exam=4';
$letters = ['A', 'B', 'C', 'D'];
$normalizestem = static fn(string $stem): string =>
    trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', core_text::strtolower($stem)));
// Three-word sequences flag close copies even when the prompt has minor edits.
$stemphrases = static function (string $stem): array {
    $words = explode(' ', $stem);
    $phrases = [];
    for ($index = 0; $index + 2 < count($words); $index++) {
        $phrases[implode(' ', array_slice($words, $index, 3))] = true;
    }
    return $phrases;
};

try {
    $candidates = array_column(json_decode(require($moodleroot . '/blocks/myprogress/foundations-exam-candidates.php'),
        true, 32, JSON_THROW_ON_ERROR), null, 'questionId');
    $areas = block_myprogress_foundations_outline_areas('en');
    $methods = block_myprogress_foundations_assessment_targets();
    $topics = block_myprogress_foundations_exam_topics();
    $drafts = [];
    $sourceid = 'FQ-e3863657257ca4198a8c6e5f';
    foreach (explode("\n\n", trim($bank)) as $entry) {
        $lines = explode("\n", $entry);
        if (count($lines) !== 23) {
            throw new InvalidArgumentException('Cada borrador debe tener 11 campos por idioma.');
        }
        [$slug, $domain, $category, $classification, $chapter, $topic, $key] = explode('|', array_shift($lines));
        $content = ['correctLabel' => $key];
        foreach (['en' => 0, 'es' => 11] as $language => $offset) {
            $content[$language] = [
                'prompt' => $lines[$offset],
                'options' => array_combine($letters, array_slice($lines, $offset + 1, 4)),
                'inference' => $lines[$offset + 5],
                'inference2' => $lines[$offset + 6],
                'reasons' => array_combine($letters, array_slice($lines, $offset + 7, 4)),
            ];
        }
        if (!isset($topics[$category]) || !($domain === 'assessment'
                ? isset($methods[$classification]) : isset($areas[$domain][$classification]))) {
            throw new InvalidArgumentException("Clasificación inválida en $topic.");
        }
        $draft = block_myprogress_foundations_validate_draft($content) + [
            'domain' => $domain,
            'category' => $category,
            'topic' => $topic,
            'status' => 'draft',
            'updated' => time(),
            'updatedBy' => (int)get_admin()->id,
        ];
        block_myprogress_foundations_require_mock_feedback($draft);
        $draft[$domain === 'assessment' ? 'assessmentMethod' : 'outlineArea'] = $classification;
        if ($chapter !== '') {
            $draft['chapter'] = $chapter;
        }
        if ($slug === $sourceid) {
            $matchingdraft = $draft;
        } else {
            $drafts[] = $draft + [
                'questionId' => 'FOM-' . substr(hash('sha256', 'Foundations Exam 4 completion:' . $slug), 0, 24),
                'reviewExam' => $examnumber,
                'source' => 'Original Foundations bilingual draft · Exam 4 · ' . $slug,
            ];
        }
    }

    $source = null;
    try {
        $item = block_myprogress_foundations_quiz_find($CFG->dataroot, $sourceid);
        $pairs = $item['formattedEnglish']['pairs'] ?? [];
        if ($item['type'] === 'matching' && in_array(['Use unilateral (Crossed-over) needling', 'To move Qi and Blood'], $pairs, true)) {
            $source = $item;
        }
    } catch (InvalidArgumentException $missing) {
        // The independent Exam 4 set is still available if this source was removed.
    }

    $lock = \core\lock\lock_config::get_lock_factory('block_myprogress_foundations_exam')->get_lock('exam-1', 10);
    if (!$lock) {
        throw new RuntimeException('El banco está ocupado. Vuelve a ejecutar el mismo comando.');
    }
    try {
        $saved = block_myprogress_foundations_read_drafts($directory);
        $corpus = array_merge(array_values($saved), array_values($candidates));
        foreach (block_myprogress_foundations_exam_numbers($directory, true) as $number) {
            $snapshot = json_decode(file_get_contents("$directory/exam-$number.json"), true, 32, JSON_THROW_ON_ERROR);
            array_push($corpus, ...($snapshot['questions'] ?? []));
        }
        $stems = [];
        foreach ($corpus as $entry) {
            foreach (['en', 'es'] as $language) {
                $stem = $normalizestem($entry[$language]['prompt'] ?? '');
                if ($stem !== '') {
                    $stems[$language][$stem] = $stemphrases($stem);
                }
            }
        }
        $isduplicate = static function (array $draft) use (&$stems, $normalizestem, $stemphrases): bool {
            foreach (['en', 'es'] as $language) {
                $stem = $normalizestem($draft[$language]['prompt']);
                if (isset($stems[$language][$stem])) {
                    return true;
                }
                $phrases = $stemphrases($stem);
                foreach ($stems[$language] ?? [] as $other) {
                    $shared = count(array_intersect_key($phrases, $other));
                    if ($shared >= 5 && 2 * $shared / (count($phrases) + count($other)) >= 0.75) {
                        return true;
                    }
                }
            }
            return false;
        };

        $available = block_myprogress_foundations_exam_questions($saved, $examnumber)
            + array_filter($saved, static fn(array $question): bool =>
                ($question['status'] ?? '') === 'draft' && ($question['reservedExam'] ?? $question['reviewExam'] ?? null) === $examnumber);
        $bydomain = array_fill_keys(array_keys(block_myprogress_foundations_exam_quotas()), 0);
        $exists = 0;
        if (in_array($examnumber, block_myprogress_foundations_exam_numbers($directory), true)
                && !is_file("$directory/exam-$examnumber.json")) {
            foreach ($drafts as $draft) {
                $id = $draft['questionId'];
                if (isset($saved[$id]) || is_file("$directory/$id.json")) {
                    $exists++;
                    continue;
                }
                $method = block_myprogress_foundations_assessment_method($draft, $candidates);
                if (!block_myprogress_foundations_has_exam_slot($available, $draft['domain'], $method, $candidates)) {
                    continue;
                }
                if ($isduplicate($draft)) {
                    echo "Omitida por similitud con una pregunta del banco: {$draft['topic']}\n";
                    continue;
                }
                block_myprogress_foundations_write_draft($directory, $id, $draft, '');
                $available[$id] = $draft;
                $saved[$id] = $draft;
                $bydomain[$draft['domain']]++;
                foreach (['en', 'es'] as $language) {
                    $stem = $normalizestem($draft[$language]['prompt']);
                    $stems[$language][$stem] = $stemphrases($stem);
                }
            }
            printf("Exam 4: %d nuevos borradores (%d entrevista, %d diferenciación, %d planificación).\n",
                array_sum($bydomain), $bydomain['assessment'], $bydomain['differentiation'], $bydomain['planning']);
            printf("Preguntas de este lote ya guardadas: %d.\n", $exists);
            echo "Revisar Exam 4: $route&statusfilter=examdraft#foundations-saved-drafts\n";
        } else {
            echo "Exam 4 ya está publicado o no existe como proyecto. No se agregaron borradores al examen.\n";
        }

        if ($source === null) {
            echo "No se encontró el par esperado de la #1272. El lote del Exam 4 se procesó por separado.\n";
        } else {
            $linked = block_myprogress_foundations_quiz_linked($source, $saved, array_column($saved, null, 'source'),
                array_column($saved, null, 'quizSourceId'));
            if ($linked !== null) {
                $id = $linked['questionId'];
                echo "Ya existe una pregunta vinculada con la #1272. Se conservó esa versión.\n";
            } elseif (!$isduplicate($matchingdraft)) {
                $record = block_myprogress_foundations_quiz_provenance($source) + $matchingdraft;
                $id = $record['questionId'];
                block_myprogress_foundations_write_draft($directory, $id, $record, '');
                echo "#1272 guardada como borrador individual.\n";
            } else {
                echo "#1272 omitida por similitud con una pregunta del banco.\n";
                $id = null;
            }
            if ($id !== null) {
                echo "$route&draft=$id#foundations-preview\n";
            }
        }
    } finally {
        $lock->release();
    }
} catch (Exception $failure) {
    fwrite(STDERR, "Moodle detuvo la carga: " . $failure->getMessage() . "\n");
    exit(1);
}
