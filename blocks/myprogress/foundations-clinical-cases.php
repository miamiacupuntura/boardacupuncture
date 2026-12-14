<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

return <<<'FOUNDATIONS_CLINICAL_CASES'
{
  "epigastric-cold": {
    "title": {
      "en": "Dull epigastric pain",
      "es": "Dolor epigástrico sordo"
    },
    "history": {
      "en": "A 46-year-old woman reports several months of dull epigastric pain that improves with pressure and a hot-water bottle. She also reports poor appetite, fatigue, and a feeling of cold.\n\nTongue: very pale, slightly swollen, with transverse cracks on one side.\nPulse: deep and weak.",
      "es": "Una mujer de 46 años refiere varios meses de dolor epigástrico sordo que mejora con la presión y una bolsa de agua caliente. También presenta poco apetito, cansancio y sensación de frío.\n\nLengua: muy pálida, ligeramente hinchada y con grietas transversales en un lado.\nPulso: profundo y débil."
    },
    "source": "Foundation Multiple Choice New.docx · #1637",
    "questions": {
      "FOM-b4c3523497e7a63ed431416d": {
        "questionId": "FOM-b4c3523497e7a63ed431416d",
        "caseId": "epigastric-cold",
        "domain": "assessment",
        "category": "diagnostics",
        "topic": "Epigastric pain: findings by examination method",
        "chapter": "ch25",
        "correctLabel": "B",
        "source": "Foundation Multiple Choice New.docx · #1637 · Linked question",
        "prompt": "Which finding is obtained by palpation rather than by observation or inquiry?",
        "options": [
          {
            "label": "A",
            "text": "Relief with a hot-water bottle"
          },
          {
            "label": "B",
            "text": "A deep, weak pulse"
          },
          {
            "label": "C",
            "text": "A very pale tongue"
          },
          {
            "label": "D",
            "text": "Poor appetite"
          }
        ],
        "explanation": "Inference step 1: The examiner evaluates pulse depth and strength by palpating the pulse.\n\nOption A: Incorrect. The patient reports the response to warmth during inquiry.\n\nOption B: Correct. Depth and strength are findings obtained by examining the pulse.\n\nOption C: Incorrect. Tongue color is recorded during observation.\n\nOption D: Incorrect. The patient reports appetite during inquiry.",
        "translations": {
          "es": {
            "prompt": "¿Qué hallazgo se obtiene por palpación, en lugar de observación o interrogatorio?",
            "options": [
              {
                "label": "A",
                "text": "Alivio con una bolsa de agua caliente"
              },
              {
                "label": "B",
                "text": "Pulso profundo y débil"
              },
              {
                "label": "C",
                "text": "Lengua muy pálida"
              },
              {
                "label": "D",
                "text": "Poco apetito"
              }
            ],
            "explanation": "Paso de inferencia 1: El examinador evalúa la profundidad y la fuerza del pulso mediante palpación.\n\nOpción A: Incorrecta. La paciente refiere el alivio con calor durante el interrogatorio.\n\nOpción B: Correcta. La profundidad y la fuerza se obtienen al examinar el pulso.\n\nOpción C: Incorrecta. El color de la lengua se registra por observación.\n\nOpción D: Incorrecta. La paciente informa sobre su apetito durante el interrogatorio."
          }
        }
      },
      "FOM-68119ef7eeb8bbac73d8f6c6": {
        "questionId": "FOM-68119ef7eeb8bbac73d8f6c6",
        "caseId": "epigastric-cold",
        "domain": "differentiation",
        "category": "casehistory",
        "topic": "Epigastric pain: pattern differentiation",
        "chapter": "ch38",
        "outlineArea": "zangfu",
        "correctLabel": "C",
        "source": "Foundation Multiple Choice New.docx · #1637 · Adapted question",
        "prompt": "Which Chinese medicine pattern best explains the epigastric pain?",
        "options": [
          {
            "label": "A",
            "text": "Food retention with Spleen deficiency and interior Cold"
          },
          {
            "label": "B",
            "text": "Liver Qi stagnation with interior Cold"
          },
          {
            "label": "C",
            "text": "Spleen and Stomach deficiency with interior Cold"
          },
          {
            "label": "D",
            "text": "Stomach Blood stasis with interior Cold"
          }
        ],
        "explanation": "Inference step 1: Relief from warmth and pressure, fatigue, and a deep weak pulse support deficiency Cold of the Middle Jiao.\n\nOption A: Incorrect. Food retention more often causes fullness or discomfort that worsens with pressure or eating.\n\nOption B: Incorrect. The history lacks prominent distension or emotional fluctuation characteristic of Liver Qi constraint.\n\nOption C: Correct. Deficiency explains the weak pulse and relief with pressure. Cold explains relief with warmth and the pale tongue.\n\nOption D: Incorrect. Blood stasis more often gives fixed, stabbing pain. The dull, pressure-relieved pain supports deficiency.",
        "translations": {
          "es": {
            "prompt": "Según la medicina china, ¿qué patrón explica mejor el dolor epigástrico?",
            "options": [
              {
                "label": "A",
                "text": "Retención de alimentos con deficiencia de Bazo y Frío interno"
              },
              {
                "label": "B",
                "text": "Estancamiento de Qi de Hígado con Frío interno"
              },
              {
                "label": "C",
                "text": "Deficiencia de Bazo y Estómago con Frío interno"
              },
              {
                "label": "D",
                "text": "Estasis de Sangre en Estómago con Frío interno"
              }
            ],
            "explanation": "Paso de inferencia 1: El alivio con calor y presión, el cansancio y el pulso profundo y débil orientan hacia Frío por deficiencia en el Jiao medio.\n\nOpción A: Incorrecta. La retención de alimentos suele provocar plenitud o molestias que empeoran con la presión o al comer.\n\nOpción B: Incorrecta. Faltan la distensión marcada y la variación emocional propias de la constricción del Qi de Hígado.\n\nOpción C: Correcta. La deficiencia explica el pulso débil y el alivio con presión. El Frío explica el alivio con calor y la lengua pálida.\n\nOpción D: Incorrecta. La estasis de Sangre suele dar dolor fijo y punzante. El dolor sordo que mejora con presión favorece la deficiencia."
          }
        }
      },
      "FOM-dae82e7879ae32f961d82a19": {
        "questionId": "FOM-dae82e7879ae32f961d82a19",
        "caseId": "epigastric-cold",
        "domain": "planning",
        "category": "strategies",
        "topic": "Epigastric pain: treatment principle",
        "chapter": "ch69",
        "outlineArea": "principles",
        "correctLabel": "A",
        "source": "Foundation Multiple Choice New.docx · #1637 · Linked question",
        "prompt": "Which treatment principle best matches the pattern in this case?",
        "options": [
          {
            "label": "A",
            "text": "Warm the Middle Jiao and support the Spleen and Stomach"
          },
          {
            "label": "B",
            "text": "Clear Stomach Heat and preserve fluids"
          },
          {
            "label": "C",
            "text": "Move Blood and dispel Stomach Blood stasis"
          },
          {
            "label": "D",
            "text": "Disperse retained food and reduce excess fullness"
          }
        ],
        "explanation": "Inference step 1: A warming and supporting principle addresses both the Cold and the deficiency behind the symptoms.\n\nOption A: Correct. Warming addresses Cold, and supporting the Spleen and Stomach addresses deficient Middle Jiao function.\n\nOption B: Incorrect. Clearing Heat does not match the pale tongue, cold sensation, or relief with warmth.\n\nOption C: Incorrect. Moving Blood is directed at stasis, which would be more likely with fixed, stabbing pain.\n\nOption D: Incorrect. Reducing food retention prioritizes an Excess pattern. Relief with pressure and a weak pulse favor deficiency.",
        "translations": {
          "es": {
            "prompt": "¿Qué principio de tratamiento corresponde mejor al patrón del caso?",
            "options": [
              {
                "label": "A",
                "text": "Calentar el Jiao medio y fortalecer el Bazo y el Estómago"
              },
              {
                "label": "B",
                "text": "Aclarar el Calor de Estómago y preservar los Líquidos Orgánicos"
              },
              {
                "label": "C",
                "text": "Movilizar la Sangre y dispersar la estasis de Sangre en Estómago"
              },
              {
                "label": "D",
                "text": "Dispersar la retención de alimentos y reducir la plenitud por exceso"
              }
            ],
            "explanation": "Paso de inferencia 1: Calentar y fortalecer permite abordar el Frío y la deficiencia que explican los síntomas.\n\nOpción A: Correcta. Calentar aborda el Frío. Fortalecer el Bazo y el Estómago apoya la función deficiente del Jiao medio.\n\nOpción B: Incorrecta. Aclarar Calor no concuerda con la lengua pálida, la sensación de frío ni el alivio con calor.\n\nOpción C: Incorrecta. Movilizar la Sangre se dirige a la estasis, más probable ante un dolor fijo y punzante.\n\nOpción D: Incorrecta. Dispersar la retención de alimentos prioriza un patrón de Exceso. El alivio con presión y el pulso débil favorecen la deficiencia."
          }
        }
      }
    }
  },
  "night-waking": {
    "title": {
      "en": "Night waking with palpitations",
      "es": "Despertares nocturnos con palpitaciones"
    },
    "history": {
      "en": "A 35-year-old man wakes during the night and reports palpitations, a dry mouth, and a sensation of heat in the evening. He describes mild anxiety, difficulty concentrating, and numbness in his hands at night.\n\nTongue: red, with a midline crack in the Heart area and scant coating.\nPulse: rapid and moving.",
      "es": "Un hombre de 35 años se despierta durante la noche y refiere palpitaciones, boca seca y sensación de calor al anochecer. También describe ansiedad leve, dificultad para concentrarse y entumecimiento nocturno de las manos.\n\nLengua: roja, con una grieta central en la zona de Corazón y saburra escasa.\nPulso: rápido y móvil."
    },
    "source": "Foundation Multiple Choice New.docx · #1616",
    "questions": {
      "FOM-c432405109c665e4fa137778": {
        "questionId": "FOM-c432405109c665e4fa137778",
        "caseId": "night-waking",
        "domain": "assessment",
        "category": "tonguefindings",
        "topic": "Night waking: tongue observation",
        "chapter": "ch23",
        "correctLabel": "C",
        "source": "Foundation Multiple Choice New.docx · #1616 · Linked question",
        "prompt": "Which two features of the tongue examination are described by the midline crack and the scant coating, respectively?",
        "options": [
          {
            "label": "A",
            "text": "Tongue-body color and coating amount"
          },
          {
            "label": "B",
            "text": "Tongue-body shape and coating moisture"
          },
          {
            "label": "C",
            "text": "Tongue-body shape and coating amount"
          },
          {
            "label": "D",
            "text": "Tongue-body color and coating moisture"
          }
        ],
        "explanation": "Inference step 1: Record the crack as a feature of the tongue body and the scant coating as a finding about how much coating is present.\n\nOption A: Incorrect. This identifies the coating amount correctly, but the crack describes shape. Red is the color finding.\n\nOption B: Incorrect. This identifies the tongue-body shape correctly, but scant describes how much coating is present.\n\nOption C: Correct. The crack describes the shape of the tongue body, and scant describes the amount of coating.\n\nOption D: Incorrect. The crack describes shape, and scant describes amount. Neither finding specifies coating moisture.",
        "translations": {
          "es": {
            "prompt": "¿Qué dos características de la exploración de la lengua describen, respectivamente, la grieta central y la saburra escasa?",
            "options": [
              {
                "label": "A",
                "text": "Color del cuerpo de la lengua y cantidad de saburra"
              },
              {
                "label": "B",
                "text": "Forma del cuerpo de la lengua y humedad de la saburra"
              },
              {
                "label": "C",
                "text": "Forma del cuerpo de la lengua y cantidad de saburra"
              },
              {
                "label": "D",
                "text": "Color del cuerpo de la lengua y humedad de la saburra"
              }
            ],
            "explanation": "Paso de inferencia 1: Registra la grieta como un hallazgo del cuerpo de la lengua y la saburra escasa según la cantidad presente.\n\nOpción A: Incorrecta. Identifica bien la cantidad de saburra, pero la grieta describe la forma. El rojo es el hallazgo de color.\n\nOpción B: Incorrecta. Identifica bien la forma del cuerpo de la lengua, pero escasa indica cuánta saburra hay.\n\nOpción C: Correcta. La grieta describe la forma del cuerpo de la lengua y escasa indica la cantidad de saburra.\n\nOpción D: Incorrecta. La grieta describe la forma y escasa indica la cantidad. Ninguno de los dos hallazgos especifica la humedad de la saburra."
          }
        }
      },
      "FOM-c4b8165f1e6d92b064f912aa": {
        "questionId": "FOM-c4b8165f1e6d92b064f912aa",
        "caseId": "night-waking",
        "domain": "differentiation",
        "category": "casehistory",
        "topic": "Night waking: pattern differentiation",
        "chapter": "ch32",
        "outlineArea": "zangfu",
        "correctLabel": "D",
        "source": "Foundation Multiple Choice New.docx · #1616 · Adapted question",
        "prompt": "Which Chinese medicine pattern best explains the night waking and palpitations?",
        "options": [
          {
            "label": "A",
            "text": "Kidney Yang deficiency"
          },
          {
            "label": "B",
            "text": "Heart Fire"
          },
          {
            "label": "C",
            "text": "Liver Yin deficiency with Empty Heat"
          },
          {
            "label": "D",
            "text": "Heart Yin deficiency"
          }
        ],
        "explanation": "Inference step 1: Palpitations and disturbed sleep point to the Heart. Evening heat, dryness, and a red tongue with scant coating favor Yin deficiency.\n\nOption A: Incorrect. Kidney Yang deficiency would be supported by Cold signs and a pale tongue rather than evening heat and a red tongue.\n\nOption B: Incorrect. Heart Fire can disturb sleep, but scant coating and evening heat favor Yin deficiency over Full Heat.\n\nOption C: Incorrect. Evening heat and scant coating support Yin deficiency. Palpitations and the Heart-area crack give stronger support to Heart involvement in this case.\n\nOption D: Correct. Heart Yin deficiency accounts for palpitations and night waking alongside the dryness and signs of Empty Heat.",
        "translations": {
          "es": {
            "prompt": "Según la medicina china, ¿qué patrón explica mejor los despertares nocturnos y las palpitaciones?",
            "options": [
              {
                "label": "A",
                "text": "Deficiencia de Yang de Riñón"
              },
              {
                "label": "B",
                "text": "Fuego de Corazón"
              },
              {
                "label": "C",
                "text": "Deficiencia de Yin de Hígado con Calor por deficiencia"
              },
              {
                "label": "D",
                "text": "Deficiencia de Yin de Corazón"
              }
            ],
            "explanation": "Paso de inferencia 1: Las palpitaciones y el sueño alterado orientan hacia el Corazón. El calor al anochecer, la sequedad y la lengua roja con saburra escasa favorecen la deficiencia de Yin.\n\nOpción A: Incorrecta. La deficiencia de Yang de Riñón se apoyaría en signos de Frío y lengua pálida, en vez de calor vespertino y lengua roja.\n\nOpción B: Incorrecta. El Fuego de Corazón puede alterar el sueño, pero la saburra escasa y el calor vespertino favorecen la deficiencia de Yin sobre el Calor por Exceso.\n\nOpción C: Incorrecta. El calor vespertino y la saburra escasa apoyan la deficiencia de Yin. En este caso, las palpitaciones y la grieta en la zona de Corazón orientan más hacia el Corazón.\n\nOpción D: Correcta. La deficiencia de Yin de Corazón explica las palpitaciones y los despertares junto con la sequedad y los signos de Calor por deficiencia."
          }
        }
      },
      "FOM-b26b6c852ee8bc9a8620de84": {
        "questionId": "FOM-b26b6c852ee8bc9a8620de84",
        "caseId": "night-waking",
        "domain": "planning",
        "category": "strategies",
        "topic": "Night waking: treatment principle",
        "chapter": "ch69",
        "outlineArea": "principles",
        "correctLabel": "A",
        "source": "Foundation Multiple Choice New.docx · #1616 · Linked question",
        "prompt": "Which treatment principle best addresses the findings responsible for the disturbed sleep?",
        "options": [
          {
            "label": "A",
            "text": "Nourish Heart Yin, clear Empty Heat, and calm the Shen"
          },
          {
            "label": "B",
            "text": "Drain Full Heart Fire and clear Heat from the Small Intestine"
          },
          {
            "label": "C",
            "text": "Warm and tonify Kidney Yang"
          },
          {
            "label": "D",
            "text": "Resolve Phlegm-Dampness and open the orifices"
          }
        ],
        "explanation": "Inference step 1: The sleep disturbance is accompanied by Heart signs and deficiency Heat. The principle should nourish Yin and calm the Shen.\n\nOption A: Correct. Nourishing Heart Yin addresses the deficiency, while clearing Empty Heat and calming the Shen addresses the related symptoms.\n\nOption B: Incorrect. Draining Full Fire does not address the deficient fluids suggested by dryness and scant coating.\n\nOption C: Incorrect. Warming Kidney Yang would be appropriate for a Cold presentation. The case describes evening heat and dryness.\n\nOption D: Incorrect. There is no prominent sticky coating, chest oppression, or mental clouding to support Phlegm-Dampness as the primary mechanism.",
        "translations": {
          "es": {
            "prompt": "¿Qué principio de tratamiento aborda mejor los hallazgos responsables del sueño alterado?",
            "options": [
              {
                "label": "A",
                "text": "Nutrir el Yin de Corazón, aclarar el Calor por deficiencia y calmar el Shen"
              },
              {
                "label": "B",
                "text": "Drenar el Fuego por Exceso de Corazón y aclarar el Calor de Intestino Delgado"
              },
              {
                "label": "C",
                "text": "Calentar y tonificar el Yang de Riñón"
              },
              {
                "label": "D",
                "text": "Resolver Flema-Humedad y abrir los orificios"
              }
            ],
            "explanation": "Paso de inferencia 1: El sueño alterado se acompaña de signos de Corazón y Calor por deficiencia. El principio debe nutrir el Yin y calmar el Shen.\n\nOpción A: Correcta. Nutrir el Yin de Corazón aborda la deficiencia. Aclarar el Calor por deficiencia y calmar el Shen aborda los síntomas asociados.\n\nOpción B: Incorrecta. Drenar Fuego por Exceso no aborda la deficiencia de líquidos que sugieren la sequedad y la saburra escasa.\n\nOpción C: Incorrecta. Calentar el Yang de Riñón sería adecuado para una presentación de Frío. Aquí se describen calor vespertino y sequedad.\n\nOpción D: Incorrecta. Faltan la saburra pegajosa marcada, la opresión torácica y el embotamiento mental que apoyarían Flema-Humedad como mecanismo principal."
          }
        }
      }
    }
  }
}
FOUNDATIONS_CLINICAL_CASES;
