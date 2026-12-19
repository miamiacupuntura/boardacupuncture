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
        "prompt": "During the examination, which finding should be recorded under palpation?",
        "options": [
          {
            "label": "A",
            "text": "Pain relief with warmth"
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
        "explanation": "Inference step 1: A deep pulse is felt with firmer pressure. Pulse strength is also assessed by touch.\n\nOption A: Incorrect. The patient describes how the pain responds to warmth during inquiry.\n\nOption B: Correct. Depth and strength are assessed when palpating the pulse.\n\nOption C: Incorrect. Tongue color is assessed by observation.\n\nOption D: Incorrect. Appetite is assessed by asking the patient.",
        "translations": {
          "es": {
            "prompt": "Durante la exploración, ¿qué hallazgo debe registrarse en la sección de palpación?",
            "options": [
              {
                "label": "A",
                "text": "Alivio del dolor con calor"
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
            "explanation": "Paso de inferencia 1: El pulso profundo se percibe al ejercer mayor presión. Su fuerza también se evalúa mediante el tacto.\n\nOpción A: Incorrecta. La paciente describe cómo responde el dolor al calor durante el interrogatorio.\n\nOpción B: Correcta. La profundidad y la fuerza se evalúan al palpar el pulso.\n\nOpción C: Incorrecta. El color de la lengua se evalúa por observación.\n\nOpción D: Incorrecta. El apetito se evalúa al preguntarle a la paciente."
          }
        },
        "assessmentMethod": "palpation"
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
        "prompt": "Which Chinese medicine pattern best accounts for the pain, the factors that relieve it, and the examination findings?",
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
        "explanation": "Inference step 1: Dull pain relieved by pressure, fatigue, and a weak pulse support deficiency.\n\nInference step 2: Relief with warmth, a pale tongue, and poor appetite support deficiency Cold involving the Spleen and Stomach.\n\nOption A: Incorrect. The case does not describe post-meal fullness or pain that worsens with pressure, which would support food retention.\n\nOption B: Incorrect. Distension or a link with emotional stress would support Liver Qi stagnation. The weak pulse and relief with pressure favor deficiency here.\n\nOption C: Correct. This pattern accounts for both the signs of deficiency and the relief with warmth.\n\nOption D: Incorrect. Fixed, stabbing pain would support Blood stasis. The dull pain improves with pressure.",
        "translations": {
          "es": {
            "prompt": "Según la medicina china, ¿qué patrón explica mejor el dolor, los factores que lo alivian y los hallazgos de la exploración?",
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
            "explanation": "Paso de inferencia 1: El dolor sordo que mejora con la presión, el cansancio y el pulso débil orientan hacia deficiencia.\n\nPaso de inferencia 2: El alivio con calor, la lengua pálida y el poco apetito orientan hacia Frío por deficiencia de Bazo y Estómago.\n\nOpción A: Incorrecta. El caso no describe plenitud después de comer ni dolor que empeore con la presión, datos que apoyarían la retención de alimentos.\n\nOpción B: Incorrecta. La distensión o la relación con el estrés emocional apoyarían el estancamiento de Qi de Hígado. Aquí, el pulso débil y el alivio con la presión favorecen la deficiencia.\n\nOpción C: Correcta. Este patrón explica tanto los signos de deficiencia como el alivio con calor.\n\nOpción D: Incorrecta. El dolor fijo y punzante orientaría hacia estasis de Sangre. Aquí el dolor es sordo y mejora con la presión."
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
        "prompt": "Which Chinese medicine treatment principle best addresses both the cause of the pain and the underlying deficiency?",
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
        "explanation": "Inference step 1: Relief with warmth points to interior Cold, while relief with pressure and a weak pulse point to deficiency.\n\nInference step 2: The treatment principle should address both the Cold and the weakened function of the Middle Jiao.\n\nOption A: Correct. Warming addresses the Cold. Supporting the Spleen and Stomach addresses the underlying deficiency.\n\nOption B: Incorrect. The pale tongue, sensation of cold, and relief with warmth favor Cold.\n\nOption C: Incorrect. Blood stasis would be a stronger explanation if the pain were fixed and stabbing.\n\nOption D: Incorrect. Reducing food retention would target excess fullness. Relief with pressure and a weak pulse favor deficiency.",
        "translations": {
          "es": {
            "prompt": "¿Qué principio terapéutico de la medicina china aborda mejor la causa del dolor y la deficiencia subyacente?",
            "options": [
              {
                "label": "A",
                "text": "Calentar el Jiao medio y fortalecer el Bazo y el Estómago"
              },
              {
                "label": "B",
                "text": "Disipar el Calor de Estómago y preservar los líquidos orgánicos"
              },
              {
                "label": "C",
                "text": "Movilizar la Sangre y resolver la estasis de Sangre en Estómago"
              },
              {
                "label": "D",
                "text": "Dispersar la retención de alimentos y reducir la plenitud por exceso"
              }
            ],
            "explanation": "Paso de inferencia 1: El alivio con calor orienta hacia Frío interno. El alivio con la presión y el pulso débil orientan hacia deficiencia.\n\nPaso de inferencia 2: El principio terapéutico debe abordar tanto el Frío como la función debilitada del Jiao medio.\n\nOpción A: Correcta. Calentar aborda el Frío. Fortalecer el Bazo y el Estómago aborda la deficiencia subyacente.\n\nOpción B: Incorrecta. La lengua pálida, la sensación de frío y el alivio con calor orientan hacia Frío.\n\nOpción C: Incorrecta. La estasis de Sangre sería más probable si el dolor fuera fijo y punzante.\n\nOpción D: Incorrecta. Dispersar la retención de alimentos trataría la plenitud por exceso. El alivio con la presión y el pulso débil favorecen la deficiencia."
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
        "prompt": "How should the midline crack and the scant coating be classified in the tongue examination, respectively?",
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
        "explanation": "Inference step 1: A crack is a structural feature of the tongue body. Scant describes how much coating is present.\n\nOption A: Incorrect. The coating category is correct. The crack describes shape, while redness describes color.\n\nOption B: Incorrect. The tongue-body category is correct. Scant describes quantity and tells us nothing about moisture.\n\nOption C: Correct. The crack belongs under tongue-body shape, and scant belongs under coating amount.\n\nOption D: Incorrect. Redness would be recorded as color. Neither finding describes coating moisture.",
        "translations": {
          "es": {
            "prompt": "¿Cómo se clasifican, respectivamente, la grieta central y la saburra escasa en la exploración de la lengua?",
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
            "explanation": "Paso de inferencia 1: La grieta es una característica estructural del cuerpo de la lengua. Escasa indica cuánta saburra hay.\n\nOpción A: Incorrecta. La categoría de la saburra es correcta. La grieta describe la forma y el enrojecimiento describe el color.\n\nOpción B: Incorrecta. La categoría del cuerpo de la lengua es correcta. Escasa describe la cantidad y no aporta información sobre la humedad.\n\nOpción C: Correcta. La grieta se registra en la forma del cuerpo de la lengua y la saburra escasa se registra en la cantidad de saburra.\n\nOpción D: Incorrecta. El enrojecimiento se registra como color. Ninguno de los dos hallazgos describe la humedad de la saburra."
          }
        },
        "assessmentMethod": "observation"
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
        "prompt": "Which Chinese medicine pattern best accounts for the sleep symptoms, evening heat, and tongue findings together?",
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
        "explanation": "Inference step 1: Palpitations combined with interrupted sleep favor Heart involvement.\n\nInference step 2: Evening heat, dry mouth, and a red tongue with scant coating favor Yin deficiency with Empty Heat.\n\nOption A: Incorrect. Kidney Yang deficiency would be more consistent with Cold signs and a pale, moist tongue.\n\nOption B: Incorrect. Heart Fire can cause insomnia and a red tongue. Scant coating and evening heat favor Empty Heat here.\n\nOption C: Incorrect. Liver Yin deficiency can cause Empty Heat. The combination of palpitations and interrupted sleep gives greater weight to Heart involvement in this case.\n\nOption D: Correct. Heart Yin deficiency explains the palpitations and interrupted sleep together with dryness and signs of Empty Heat.",
        "translations": {
          "es": {
            "prompt": "Según la medicina china, ¿qué patrón explica mejor el sueño interrumpido, el calor al anochecer y los hallazgos de la lengua en conjunto?",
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
            "explanation": "Paso de inferencia 1: Las palpitaciones junto con el sueño interrumpido orientan hacia el Corazón.\n\nPaso de inferencia 2: El calor al anochecer, la boca seca y la lengua roja con saburra escasa orientan hacia deficiencia de Yin con Calor por deficiencia.\n\nOpción A: Incorrecta. La deficiencia de Yang de Riñón sería más compatible con signos de Frío y una lengua pálida y húmeda.\n\nOpción B: Incorrecta. El Fuego de Corazón puede causar insomnio y lengua roja. Aquí, la saburra escasa y el calor al anochecer favorecen el Calor por deficiencia.\n\nOpción C: Incorrecta. La deficiencia de Yin de Hígado puede causar Calor por deficiencia. En este caso, la combinación de palpitaciones y sueño interrumpido da más peso a la implicación del Corazón.\n\nOpción D: Correcta. La deficiencia de Yin de Corazón explica las palpitaciones y el sueño interrumpido junto con la sequedad y los signos de Calor por deficiencia."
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
        "prompt": "Which Chinese medicine treatment principle best addresses both the disturbed sleep and the underlying pattern?",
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
        "explanation": "Inference step 1: Dry mouth, evening heat, and scant tongue coating support Yin deficiency with Empty Heat.\n\nInference step 2: The palpitations and interrupted sleep guide the treatment principle toward nourishing Heart Yin and calming the Shen.\n\nOption A: Correct. Nourishing Heart Yin addresses the deficiency. Clearing Empty Heat and calming the Shen address the associated heat and sleep disturbance.\n\nOption B: Incorrect. Draining Full Fire targets an excess mechanism. The scant coating and evening heat point to deficiency.\n\nOption C: Incorrect. Warming Kidney Yang addresses deficiency with Cold. Evening heat and dryness favor a different pattern.\n\nOption D: Incorrect. The findings supporting Yin deficiency carry more weight than a Phlegm-Dampness interpretation. The case describes scant coating.",
        "translations": {
          "es": {
            "prompt": "¿Qué principio terapéutico de la medicina china aborda mejor el sueño alterado y el patrón subyacente?",
            "options": [
              {
                "label": "A",
                "text": "Nutrir el Yin de Corazón, disipar el Calor por deficiencia y calmar el Shen"
              },
              {
                "label": "B",
                "text": "Drenar el Fuego por exceso de Corazón y disipar el Calor de Intestino Delgado"
              },
              {
                "label": "C",
                "text": "Calentar y tonificar el Yang de Riñón"
              },
              {
                "label": "D",
                "text": "Resolver la Flema-Humedad y abrir los orificios"
              }
            ],
            "explanation": "Paso de inferencia 1: La boca seca, el calor al anochecer y la saburra escasa orientan hacia deficiencia de Yin con Calor por deficiencia.\n\nPaso de inferencia 2: Las palpitaciones y el sueño interrumpido orientan el principio terapéutico a nutrir el Yin de Corazón y calmar el Shen.\n\nOpción A: Correcta. Nutrir el Yin de Corazón aborda la deficiencia. Disipar el Calor por deficiencia atiende el calor, y calmar el Shen ayuda a abordar la alteración del sueño.\n\nOpción B: Incorrecta. Drenar el Fuego por exceso se dirige a un mecanismo de exceso. La saburra escasa y el calor al anochecer orientan hacia deficiencia.\n\nOpción C: Incorrecta. Calentar el Yang de Riñón aborda un cuadro de deficiencia con Frío. El calor al anochecer y la sequedad orientan hacia otro patrón.\n\nOpción D: Incorrecta. Los hallazgos que orientan hacia deficiencia de Yin tienen más peso que los de Flema-Humedad. El caso describe una saburra escasa."
          }
        }
      }
    }
  }
}
FOUNDATIONS_CLINICAL_CASES;
