#!/usr/bin/env python3
from pathlib import Path
from html import escape

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "study-guide" / "guidelines"
OFFICIAL = "https://www.ncbahm.org/"
ACPL = "https://www.ncbahm.org/wp-content/uploads/pdf/NCBAHM_ACPL_Exam_Content_Outline-w-Bibliography_Jan_2026.pdf"
CH = "https://www.ncbahm.org/wp-content/uploads/pdf/NCBAHM_CH_Exam_Content_Outline-w-Bibliography_Jan_2026.pdf"
FOUNDATIONS_OUTLINE = (
    "https://raw.githubusercontent.com/guot-beep/acuting-os/342040855c8ab4d594dba4407bf102269ebd4259/"
    "curriculum/board/NCBAHM_FOM_Exam_Content_Outline-w-Bibliography_Jan_2026.pdf"
)
APPENDIX_A_HERBS_FILE = ROOT / "tools" / "data" / "ncbahm_2026_appendix_a_herbs.txt"

BOARDS = [
    {
        "slug": "foundations",
        "en": "Foundations of Oriental Medicine",
        "es": "Fundamentos de Medicina Oriental",
        "summary_en": "Organize theory, diagnosis, pattern differentiation and treatment principles as one reasoning chain.",
        "summary_es": "Organiza teoría, diagnóstico, diferenciación de patrones y principios de tratamiento como una sola cadena de razonamiento.",
        "scope_en": ["Foundational theories and terminology", "Four examinations and diagnostic synthesis", "Pattern differentiation", "Treatment principles and clinical reasoning"],
        "scope_es": ["Teorías y terminología fundamentales", "Cuatro exámenes y síntesis diagnóstica", "Diferenciación de patrones", "Principios de tratamiento y razonamiento clínico"],
        "study_en": "Study from findings to pattern to treatment principle. Memorized facts become useful only when they support that sequence.",
        "study_es": "Estudia desde los hallazgos al patrón y luego al principio de tratamiento. Los datos memorizados son útiles cuando apoyan esa secuencia.",
    },
    {
        "slug": "acupuncture-point-location",
        "en": "Acupuncture with Point Location",
        "es": "Acupuntura con Localización de Puntos",
        "summary_en": "Use the September 1, 2026 outline and its four weighted domains.",
        "summary_es": "Usa el temario vigente desde el 1 de septiembre de 2026 y sus cuatro dominios ponderados.",
        "scope_en": ["Point Location — 15%", "Safety — 15%", "Treatment Planning — 40%", "Treatment Techniques — 30%"],
        "scope_es": ["Localización de puntos — 15%", "Seguridad — 15%", "Planificación del tratamiento — 40%", "Técnicas de tratamiento — 30%"],
        "study_en": "Weight practice toward treatment planning and technique while preserving daily location and safety review.",
        "study_es": "Da más práctica a planificación y técnica, manteniendo repaso diario de localización y seguridad.",
        "source": ACPL,
    },
    {
        "slug": "chinese-herbal-medicine",
        "en": "Chinese Herbal Medicine",
        "es": "Medicina Herbal China",
        "summary_en": "Turn the current Board outline into a guided study route for herbs, Duì Yào pairs, formulas and clinical safety.",
        "summary_es": "Convierte el temario vigente del Board en una ruta guiada para estudiar hierbas, parejas Duì Yào, fórmulas y seguridad clínica.",
        "scope_en": ["Appendix A — individual herbs", "Appendix B — 51 Duì Yào pairs", "Appendix C — formulas", "Appendix D — obsolete substances and substitutions"],
        "scope_es": ["Apéndice A — hierbas individuales", "Apéndice B — 51 parejas Duì Yào", "Apéndice C — fórmulas", "Apéndice D — sustancias obsoletas y sustituciones"],
        "study_en": "Open the dedicated three-card guide for the herb list, formula list and current-outline analysis.",
        "study_es": "Abre la guía de tres tarjetas: listado de hierbas, listado de fórmulas y análisis del temario vigente.",
    },
    {
        "slug": "biomedicine",
        "en": "Biomedicine",
        "es": "Biomedicina",
        "summary_en": "Connect biomedical knowledge to assessment, differential diagnosis, referral and patient safety.",
        "summary_es": "Conecta conocimiento biomédico con evaluación, diagnóstico diferencial, derivación y seguridad del paciente.",
        "scope_en": ["Biomedical sciences", "History, examination and diagnostic testing", "Conditions and biomedical treatment", "Red flags, referral and public safety"],
        "scope_es": ["Ciencias biomédicas", "Historia, examen y pruebas diagnósticas", "Enfermedades y tratamiento biomédico", "Banderas rojas, derivación y seguridad pública"],
        "study_en": "Use clinical presentations, not isolated vocabulary: identify urgency, likely systems, tests and the appropriate referral boundary.",
        "study_es": "Usa presentaciones clínicas, no vocabulario aislado: identifica urgencia, sistemas probables, pruebas y el límite correcto de derivación.",
    },
]

AUDITS = {
    "foundations": [
        ("Theory", "Teoría", "Explain the governing theory in plain language.", "Explica la teoría aplicable en lenguaje claro."),
        ("Findings", "Hallazgos", "Collect and connect the four examinations instead of reading each sign alone.", "Reúne y conecta los cuatro exámenes sin interpretar cada signo de forma aislada."),
        ("Pattern", "Patrón", "Name the pattern and defend it with positive and negative evidence.", "Nombra el patrón y defiéndelo con evidencia positiva y negativa."),
        ("Principle", "Principio", "Choose a treatment principle that follows directly from the pattern.", "Elige un principio de tratamiento que se derive directamente del patrón."),
    ],
    "acupuncture-point-location": [
        ("15% · Location", "15% · Localización", "Use landmarks, proportional measurement and channel relationships.", "Usa referencias anatómicas, medidas proporcionales y relaciones de canal."),
        ("15% · Safety", "15% · Seguridad", "Review contraindications, depth, angle, adverse events and infection control.", "Repasa contraindicaciones, profundidad, ángulo, eventos adversos y control de infecciones."),
        ("40% · Planning", "40% · Planificación", "Make point selection and treatment strategy the largest practice block.", "Haz de la selección de puntos y la estrategia el bloque principal de práctica."),
        ("30% · Techniques", "30% · Técnicas", "Practice needling and adjunctive techniques through clinical decisions.", "Practica punción y técnicas complementarias mediante decisiones clínicas."),
    ],
    "chinese-herbal-medicine": [
        ("A · Herbs", "A · Hierbas", "Verify identity and part, properties, actions, indications, dosage and safety.", "Verifica identidad y parte, propiedades, acciones, indicaciones, dosis y seguridad."),
        ("B · Duì Yào", "B · Duì Yào", "Know all 51 pairs by shared strategy, division of labor, formula and safety clue.", "Domina las 51 parejas por estrategia compartida, división del trabajo, fórmula y clave de seguridad."),
        ("C · Formulas", "C · Fórmulas", "Connect ingredients and hierarchy to pattern, modification and contraindication.", "Conecta ingredientes y jerarquía con patrón, modificación y contraindicación."),
        ("D · Safety", "D · Seguridad", "Separate obsolete substances, substitutions, interactions and dispensing decisions.", "Separa sustancias obsoletas, sustituciones, interacciones y decisiones de dispensación."),
    ],
    "biomedicine": [
        ("Triage", "Triaje", "Identify emergencies and red flags before building a differential.", "Identifica emergencias y banderas rojas antes de construir el diferencial."),
        ("Assessment", "Evaluación", "Choose the relevant history, examination and diagnostic tests.", "Elige la historia, examen y pruebas diagnósticas pertinentes."),
        ("Differential", "Diferencial", "Compare likely conditions using discriminating findings.", "Compara las condiciones probables usando hallazgos discriminantes."),
        ("Boundary", "Límite", "Decide treat, co-manage, refer or activate emergency care.", "Decide tratar, co-manejar, derivar o activar atención de emergencia."),
    ],
}

RESOURCES = {
    "foundations": [
        ("Open Board course", "Abrir curso de Board", "/blocks/myprogress/study-guide.php?area=foundations", "/blocks/myprogress/study-guide.php?area=foundations"),
        ("Pattern comparisons", "Comparaciones de patrones", "../comparisons/patterns.html", "../comparisons/patterns-es.html"),
        ("Pathology comparisons", "Comparaciones de patologías", "../comparisons/pathologies.html", "../comparisons/pathologies-es.html"),
    ],
    "acupuncture-point-location": [
        ("Open Board course", "Abrir curso de Board", "/blocks/myprogress/study-guide.php?area=pointlocation", "/blocks/myprogress/study-guide.php?area=pointlocation"),
        ("Official 2026 outline", "Temario oficial 2026", ACPL, ACPL),
    ],
    "chinese-herbal-medicine": [],
    "biomedicine": [
        ("Open Board course", "Abrir curso de Board", "/blocks/myprogress/study-guide.php?area=biomedicine", "/blocks/myprogress/study-guide.php?area=biomedicine"),
    ],
}

def top(lang, title, alternate, back="../board-guidelines", css_version="20261027-7"):
    es = lang == "es"
    suffix = "-es.html" if es else ".html"
    return f'''<!doctype html><html lang="{lang}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="{escape(title)}"><title>{escape(title)} | AcupunctureTests</title><link rel="alternate" hreflang="{'en' if es else 'es'}" href="{alternate}"><link rel="stylesheet" href="guidelines.css?v={css_version}"></head><body><header class="guide-topbar"><div class="guide-shell guide-topbar__inner"><a class="guide-brand" href="{back}{suffix}">☯ AcupunctureTests · {'Guías de Board' if es else 'Board Guidelines'}</a><div class="guide-actions"><a class="guide-button guide-button--outline" href="{alternate}">{'English' if es else 'Español'}</a><a class="guide-button guide-button--outline" href="/my/">← Dashboard</a></div></div></header><main class="guide-shell">'''

def foot(es=False, returnscript=False):
    script = '<script src="guideline-return.js?v=20261029-1"></script>' if returnscript else ''
    return f'''</main><footer class="guide-footer"><div class="guide-shell">{'Revisado el 27 de octubre de 2026 · El temario oficial vigente siempre prevalece.' if es else 'Reviewed October 27, 2026 · The current official outline always controls.'}</div></footer>{script}</body></html>'''


def appendix_a_herbs():
    herbs = [line.strip() for line in APPENDIX_A_HERBS_FILE.read_text(encoding="utf-8").splitlines() if line.strip()]
    if len(herbs) != 304:
        raise ValueError(f"Expected 304 herbs in the 2026 NCBAHM Appendix A roster, found {len(herbs)}")
    return herbs


def appendix_a_roster(es=False):
    items = []
    for entry in appendix_a_herbs():
        pinyin, separator, latin = entry.rpartition(" (")
        if not separator or not latin.endswith(")"):
            raise ValueError(f"Invalid Appendix A herb entry: {entry}")
        items.append(f'<li><strong>{escape(pinyin)}</strong><span>{escape(latin[:-1])}</span></li>')
    return f'''<section class="guide-section guide-section--annex" id="appendix-a-current-roster"><p class="guide-eyebrow">{'Anexo · Apéndice A vigente' if es else 'Annex · Current Appendix A'}</p><h2>{'Listado oficial de 304 hierbas individuales' if es else 'Official roster of 304 individual herbs'}</h2><p>{'Transcripción de Appendix A del Chinese Herbology Content Outline de NCBAHM, efectivo el 1 de septiembre de 2026. El Board indica que el examen se concentra en esta lista, pero puede mencionar otras hierbas y usarlas como distractores.' if es else 'Transcribed from Appendix A of the NCBAHM Chinese Herbology Content Outline, effective September 1, 2026. The Board states that the exam focuses on this roster, but other herbs may still be mentioned and used as distractors.'}</p><ol class="guide-herb-roster">{''.join(items)}</ol><div class="guide-annex-source"><strong>{'Fuente oficial:' if es else 'Official source:'}</strong> <a href="{CH}" target="_blank" rel="noopener">NCBAHM · Chinese Herbology Content Outline 2026 ↗</a> · <a href="#appendix-a-study">{'Volver a la sección de estudio ↑' if es else 'Back to the study section ↑'}</a></div></section>'''

def foundations_page(board, lang):
    es = lang == "es"

    def localized(en, es_text):
        return es_text if es else en

    def cells(headers, rows):
        headings = "".join(f'<th scope="col">{escape(header)}</th>' for header in headers)
        body = "".join(
            f'<tr><th scope="row">{escape(label)}</th>' +
            "".join(f'<td>{escape(value)}</td>' for value in values) + '</tr>'
            for label, *values in rows
        )
        return f'<div class="guide-table-wrap"><table class="guide-table"><thead><tr>{headings}</tr></thead><tbody>{body}</tbody></table></div>'

    def paragraph(en, es_text):
        return f'<p>{escape(localized(en, es_text))}</p>'

    concepts = [
        (localized("Finding", "Hallazgo"), localized("An observation, symptom or examination result that can support a pattern.", "Observación, síntoma o resultado de la exploración que puede apoyar un patrón.")),
        (localized("Pathomechanism", "Mecanismo patológico"), localized("The process that explains how the findings are related within a Chinese medicine framework.", "Proceso que explica cómo se relacionan los hallazgos dentro de un marco de medicina china.")),
        (localized("Pattern", "Patrón"), localized("An interpretation supported by a group of findings.", "Interpretación respaldada por un conjunto de hallazgos.")),
        (localized("Treatment principle", "Principio de tratamiento"), localized("The therapeutic objective that follows from the pattern and the priorities of the case.", "Objetivo terapéutico que se deriva del patrón y de las prioridades del caso.")),
    ]
    domains = [
        (localized("I. Patient Assessment Methods", "I. Métodos de evaluación del paciente"), "28%", localized("Choose the appropriate examination and interpret what it reveals.", "Elige el método de evaluación adecuado e interpreta lo que revela.")),
        (localized("II. Pathomechanisms and Pattern Differentiation", "II. Mecanismos patológicos y diferenciación de patrones"), "38%", localized("Combine findings, identify a pattern and explain the underlying process.", "Combina los hallazgos, identifica el patrón y explica el proceso que lo sustenta.")),
        (localized("III. Treatment Planning", "III. Planificación del tratamiento"), "34%", localized("Choose and prioritize a principle, explain the plan and adapt it to the patient’s response.", "Elige y prioriza un principio, explica el plan y adáptalo a la respuesta del paciente.")),
    ]
    examinations = [
        (localized("Observation", "Observación"), "6%", localized("Shen, appearance, tongue body and coating, movement and visible excretions.", "Shen, aspecto general, cuerpo y saburra de la lengua, movimiento y excreciones visibles.")),
        (localized("Listening and smelling", "Escucha y olfacción"), "3%", localized("Breathing sounds, voice, speech and odors.", "Ruidos respiratorios, voz, habla y olores.")),
        (localized("Inquiry", "Interrogatorio"), "10%", localized("Main complaint, follow-up questions, review of systems, relevant causes and medical history.", "Motivo de consulta, preguntas de seguimiento, revisión por sistemas, causas pertinentes y antecedentes.")),
        (localized("Palpation", "Palpación"), "9%", localized("Rate, depth and strength of the radial pulse, plus findings from tissues and channels.", "Frecuencia, profundidad y fuerza del pulso radial, además de hallazgos en tejidos y canales.")),
    ]
    frameworks = [
        localized("Yin and Yang, Five Elements, Eight Principles, Qi, Blood and Body Fluids.", "Yin y Yang, Cinco Fases, Ocho Principios, Qi, Sangre y líquidos corporales."),
        localized("Channels and collaterals, Zang Fu and the Chinese organ clock.", "Canales y colaterales, Zang Fu y reloj de órganos de la medicina china."),
        localized("Six Stages, Four Levels and Triple Burner.", "Seis Etapas, Cuatro Niveles y Triple Recalentador."),
        localized("Internal, external and miscellaneous causes, including emotions, climate, diet, lifestyle and trauma.", "Causas internas, externas y diversas, como emociones, clima, dieta, estilo de vida y traumatismos."),
    ]
    framework_list = '<ul>' + ''.join(f'<li>{escape(item)}</li>' for item in frameworks) + '</ul>'
    practice = [
        (localized("Build the foundation", "Construye la base"), localized("Review core theory with the Yin and Yang chapter, then practice identifying which findings come from each of the four examinations.", "Repasa la teoría con el capítulo de Yin y Yang y practica identificar de cuál de los cuatro exámenes procede cada hallazgo.")),
        (localized("Distinguish nearby patterns", "Distingue patrones parecidos"), localized("Choose two patterns with overlapping signs. List their shared clues and the findings that separate them.", "Elige dos patrones con signos compartidos. Anota las coincidencias y los hallazgos que los distinguen.")),
        (localized("Practice the full decision", "Practica la decisión completa"), localized("Work through a mixed set. For each missed question, record whether the problem was gathering evidence, differentiating patterns or selecting a principle.", "Resuelve un bloque mixto. En cada error, anota si faltó recoger evidencia, diferenciar patrones o elegir el principio de tratamiento.")),
    ]
    resources = [
        (localized("Yin and Yang chapter", "Capítulo de Yin y Yang"), localized("../foundations/yin-yang.html", "../foundations/yin-yang-es.html")),
        (localized("Pattern comparisons", "Comparaciones de patrones"), localized("../comparisons/patterns.html", "../comparisons/patterns-es.html")),
        (localized("Pathology comparisons", "Comparaciones de patologías"), localized("../comparisons/pathologies.html", "../comparisons/pathologies-es.html")),
        (localized("Foundations course and simulation", "Curso y simulación de Foundations"), "/blocks/menu/board.php?board=foundations"),
        (localized("Foundations Study Guide", "Guía de estudio de Foundations"), "/blocks/myprogress/study-guide.php?area=foundations"),
    ]
    resource_links = '<div class="guide-resource-list">' + ''.join(
        f'<a class="guide-resource" href="{escape(url)}"><span>{escape(label)}</span><strong aria-hidden="true">→</strong></a>'
        for label, url in resources
    ) + '</div>'
    steps = [
        ("starting-point", localized("Identify four different types of information", "Distingue cuatro tipos de información"),
         cells((localized("Concept", "Concepto"), localized("What it means", "Qué significa")), concepts)),
        ("exam-domains", localized("Exam domains and weights", "Dominios del examen y sus pesos"),
         cells((localized("Domain", "Dominio"), localized("Weight", "Peso"), localized("What to practice", "Qué debes practicar")), domains)),
        ("patient-assessment", localized("Domain I · Collect the findings", "Dominio I · Recoge los hallazgos"),
         cells((localized("Examination", "Examen"), localized("Weight", "Peso"), localized("Focus", "Enfoque")), examinations) +
         paragraph("Practice choosing the next question or examination finding that would help separate two plausible patterns.", "Practica elegir la siguiente pregunta o hallazgo de la exploración que ayudaría a distinguir entre dos patrones plausibles.")),
        ("pattern-differentiation", localized("Domain II · Explain and differentiate", "Dominio II · Explica y diferencia"),
         paragraph("Connect the findings before settling on a pattern. Compare an alternative and name the evidence that tips the balance.", "Relaciona los hallazgos antes de decidir el patrón. Compara una alternativa y señala la evidencia que inclina la decisión.") + framework_list),
        ("treatment-planning", localized("Domain III · Set the treatment priorities", "Dominio III · Fija las prioridades de tratamiento"),
         paragraph("State a treatment principle that follows from the pattern. Distinguish the root from the branch, establish what takes priority and explain which changes would prompt you to revise the plan.", "Formula un principio de tratamiento que se derive del patrón. Distingue la raíz de la rama, establece qué tiene prioridad y explica qué cambios te harían revisar el plan.") +
         paragraph("Practice explaining the plan in plain language. The outline also covers self-care and dietary counseling within Chinese medicine.", "Practica explicar el plan en lenguaje claro. El temario también incluye orientación sobre autocuidado y alimentación en medicina china.")),
        ("worked-example", localized("Worked example · Two Heat patterns", "Ejemplo guiado · Dos patrones de Calor"),
         paragraph("A study case gives afternoon warmth, night sweats, a red tongue with scant coating and a thin rapid pulse. These findings together support Heat from Yin deficiency. A thick yellow coating and a forceful rapid pulse would shift the comparison toward Excess Heat.", "Un caso de estudio presenta calor vespertino, sudoración nocturna, lengua roja con escasa saburra y pulso rápido y fino. En conjunto, los hallazgos apoyan Calor por Deficiencia de Yin. Una saburra amarilla gruesa y un pulso rápido y fuerte orientarían la comparación hacia Calor por Exceso.") +
         paragraph("For the first cluster, explain the principle of nourishing Yin and clearing deficiency Heat. Name the tongue or pulse finding you used to distinguish the two patterns.", "Para el primer conjunto, explica el principio de nutrir el Yin y aclarar el Calor por Deficiencia. Señala qué hallazgo de la lengua o del pulso te permitió distinguir los dos patrones.")),
        ("study-route", localized("Put the study sequence into practice", "Pon en práctica la ruta de estudio"),
         cells((localized("Step", "Paso"), localized("Activity", "Actividad")), practice) + resource_links),
        ("readiness", localized("Check your readiness", "Comprueba tu preparación"),
         paragraph("Take one unfamiliar question and identify which findings matter, which pattern they support, which alternative they weaken, and which treatment principle follows. Then check your performance in each of the three domains.", "Toma una pregunta nueva e identifica qué hallazgos importan, qué patrón apoyan, qué alternativa debilitan y qué principio de tratamiento se deriva. Después revisa tu desempeño en los tres dominios.")),
    ]
    title = board["es" if es else "en"]
    alternate = localized("foundations-es.html", "foundations.html")
    summary = localized(
        "Study the three exam domains in order, from patient findings to pattern differentiation and treatment planning.",
        "Estudia los tres dominios del examen en orden, desde los hallazgos del paciente hasta la diferenciación de patrones y la planificación del tratamiento.",
    )
    html = top(lang, title, alternate)
    html += f'<section class="guide-hero" style="padding-block:clamp(16px,3vw,26px)"><p class="guide-eyebrow">{localized("Board guideline", "Guía de Board")}</p><h1 style="font-size:clamp(1.8rem,4vw,2.6rem)">{escape(title)}</h1><p>{escape(summary)}</p></section>'
    html += f'<p class="guide-alert">{localized("Continuous reading based on the NCBAHM outline effective September 1, 2026.", "Lectura continua basada en el temario de NCBAHM vigente desde el 1 de septiembre de 2026.")}</p>'
    html += '<section class="guide-reading-flow" aria-label="' + localized("Study sequence", "Ruta de estudio") + '">'
    for number, (slug, heading, content) in enumerate(steps, 1):
        last = " guide-reading-step--last" if number == len(steps) else ""
        html += f'<article class="guide-reading-step{last}" id="{slug}"><div class="guide-reading-step__number" aria-hidden="true">{number}</div><div><h2>{escape(heading)}</h2>{content}</div></article>'
    html += '</section>'
    html += f'<section class="guide-section"><h2>{localized("Source", "Fuente")}</h2>'
    html += paragraph(
        "NCBAHM, Foundations of Oriental Medicine Content Outline, pages 1–3. Effective September 1, 2026.",
        "NCBAHM, Foundations of Oriental Medicine Content Outline, páginas 1–3. Vigente desde el 1 de septiembre de 2026.",
    )
    html += f'<a href="{FOUNDATIONS_OUTLINE}">{localized("Read the outline PDF (archived copy)", "Leer el temario en PDF (copia archivada)")}</a> · <a href="{OFFICIAL}">NCBAHM</a></section>'
    return html + foot(es).replace(
        localized("Reviewed October 27, 2026", "Revisado el 27 de octubre de 2026"),
        localized("Reviewed December 8, 2026", "Revisado el 8 de diciembre de 2026"),
    )


def board_page(board, lang):
    if board["slug"] == "foundations":
        return foundations_page(board, lang)
    es = lang == "es"
    title = board["es" if es else "en"]
    summary = board["summary_es" if es else "summary_en"]
    scope = board["scope_es" if es else "scope_en"]
    study = board["study_es" if es else "study_en"]
    suffix = "-es" if es else ""
    alternate = f'{board["slug"]}{"" if es else "-es"}.html'
    source = board.get("source", OFFICIAL)
    herbal = board["slug"] == "chinese-herbal-medicine"
    html = top(lang, title, alternate, css_version="20261029-1" if herbal else "20261027-7")
    html += f'''<section class="guide-hero"><p class="guide-eyebrow">{'Guía de Board' if es else 'Board guideline'}</p><h1>{escape(title)}</h1><p>{escape(summary)}</p></section>'''
    if herbal:
        html += f'''<div class="guide-alert"><strong>{'Documento de lectura continua.' if es else 'Continuous reading document.'}</strong> {'Lee de arriba hacia abajo sin cambiar de página. Esta guía contiene el orden de estudio, los cambios principales, las prioridades y el control final.' if es else 'Read from top to bottom without changing pages. This guide contains the study order, key changes, priorities and final review.'}</div>'''
    else:
        html += f'''<div class="guide-alert"><strong>{'Límite de la guía:' if es else 'Guide boundary:'}</strong> {'Este mapa organiza el estudio; no reemplaza el manual del candidato, el temario oficial ni las reglas de elegibilidad.' if es else 'This map organizes study; it does not replace the candidate handbook, official content outline or eligibility rules.'}</div>'''
        cards = [
            ("1", "Alcance principal" if es else "Core scope", scope),
            ("2", "Método de estudio" if es else "Study method", [study]),
            ("3", "Auditoría antes del examen" if es else "Pre-exam audit", ["Confirmar versión y fecha del temario oficial." if es else "Confirm the official outline version and effective date.", "Relacionar cada recurso del curso con una competencia del temario." if es else "Map every course resource to an outline competency.", "Separar contenido oficial, material educativo y reglas clínicas o legales." if es else "Separate official scope, educational material, and clinical or legal rules."]),
        ]
    if herbal:
        transition_rows = [
            ("Organización" if es else "Organization", "Hierbas y fórmulas eran los dos listados centrales de preparación." if es else "Herbs and formulas were the two central preparation lists.", "El alcance se organiza en A: hierbas, B: 51 Duì Yào, C: fórmulas y D: sustancias obsoletas y sustituciones." if es else "The scope is organized into A: herbs, B: 51 Duì Yào, C: formulas and D: obsolete substances and substitutions.", "Estudia en el orden A → B → C e integra D desde el comienzo." if es else "Study in A → B → C order and integrate D from the beginning."),
            ("Hierbas" if es else "Herbs", "Nombre, categoría, propiedades, acciones e indicaciones." if es else "Name, category, properties, actions and indications.", "Conserva esa base y añade identidad/parte, dosis, preparación, seguridad y selección dentro de casos." if es else "Keep that foundation and add identity/part, dosage, preparation, safety and case-based selection.", "No vuelvas a empezar; amplía cada ficha hasta poder tomar una decisión." if es else "Do not restart; expand each herb profile until you can make a decision."),
            ("Duì Yào", "Las parejas podían aparecer dentro de materia médica o al estudiar ingredientes de fórmulas." if es else "Pairs could appear within materia medica or while studying formula ingredients.", "Appendix B las convierte en un bloque explícito de 51 parejas." if es else "Appendix B makes them an explicit block of 51 pairs.", "Aprende primero las hierbas por separado y después el trabajo conjunto." if es else "Learn the herbs separately first, then their combined work."),
            ("Fórmulas" if es else "Formulas", "Reconocimiento del nombre, ingredientes, acción e indicación principal." if es else "Recognition of name, ingredients, action and primary indication.", "Mayor aplicación de jerarquía, estrategia, modificación, comparación y seguridad." if es else "Greater application of hierarchy, strategy, modification, comparison and safety.", "Practica por qué una fórmula corresponde y otra cercana no." if es else "Practice why one formula fits and a similar one does not."),
            ("Sustancias obsoletas" if es else "Obsolete substances", "Podían aparecer en listas antiguas o en la composición clásica de una fórmula." if es else "They could appear in older lists or in a formula’s classical composition.", "Appendix D separa nueve sustancias obsoletas y sus sustituciones." if es else "Appendix D separates nine obsolete substances and their substitutions.", "Reconócelas para seguridad; no las elijas como tratamientos activos." if es else "Recognize them for safety; do not select them as active treatments."),
        ]
        appendix_rows = [
            ("A", "Hierbas individuales" if es else "Individual herbs", "Identidad, propiedades, acciones, indicaciones, dosis, preparación y seguridad." if es else "Identity, properties, actions, indications, dosage, preparation and safety.", "Distinguir la mejor opción dentro de un caso." if es else "Distinguish the best option within a case."),
            ("B", "51 parejas Duì Yào" if es else "51 Duì Yào pairs", "Trabajo conjunto, aporte de cada hierba, fórmula representativa y seguridad." if es else "Combined job, each herb’s contribution, representative formula and safety.", "Explicar por qué la combinación funciona mejor que cada componente aislado." if es else "Explain why the combination works better than either component alone."),
            ("C", "Fórmulas" if es else "Formulas", "Ingredientes, jerarquía, patrón, modificaciones, comparaciones y contraindicaciones." if es else "Ingredients, hierarchy, pattern, modifications, comparisons and contraindications.", "Seleccionar y modificar desde el patrón del paciente." if es else "Select and modify from the patient’s pattern."),
            ("D", "Obsoletas y sustituciones" if es else "Obsolete substances and substitutions", "Estatus, riesgo o protección y alternativa apropiada." if es else "Status, safety or protection issue and appropriate alternative.", "Evitar una respuesta terapéutica insegura u obsoleta." if es else "Avoid an unsafe or obsolete therapeutic answer."),
        ]
        priority_rows = [
            ("Hierba" if es else "Herb", "Identidad, pista distintiva, dosis y seguridad." if es else "Identity, distinguishing clue, dosage and safety.", "Solo nombre y traducción." if es else "Name and translation alone."),
            ("Duì Yào", "Trabajo conjunto y función diferente de cada componente." if es else "Combined job and the different function of each component.", "Memorizar dos nombres sin explicar la relación." if es else "Memorizing two names without explaining the relationship."),
            ("Fórmula" if es else "Formula", "Patrón, jerarquía, comparación, modificación y contraindicación." if es else "Pattern, hierarchy, comparison, modification and contraindication.", "Lista aislada de ingredientes." if es else "An isolated ingredient list."),
            ("Seguridad" if es else "Safety", "Procesamiento, interacciones, embarazo, toxicidad, obsoletas y sustitutos." if es else "Processing, interactions, pregnancy, toxicity, obsolete substances and substitutes.", "Dejarla como repaso separado al final." if es else "Leaving it as a separate review at the end."),
        ]
        module_rows = [
            ("Single Herbs Comparisons", "Después de revisar el mapa A–D." if es else "After reviewing the A–D map.", "Elige una categoría y lee sus comparaciones en secuencia; escribe la pista que separa cada par." if es else "Choose one category and read its comparisons in sequence; write the clue that separates each pair.", "Tres reglas de contraste que puedas explicar sin mirar." if es else "Three contrast rules you can explain without looking."),
            ("Secondary Actions · Herb Families & Parts · Name Traps", "Cuando ya reconoces la acción principal de la hierba." if es else "Once you recognize the herb’s primary action.", "Comprueba acciones secundarias, identidad, parte medicinal y nombres que se confunden." if es else "Check secondary actions, identity, medicinal part and confusing names.", "Una lista corta de errores que no debes repetir." if es else "A short list of errors not to repeat."),
            ("Duì Yào Pairs", "Después de dominar las hierbas que forman la pareja." if es else "After mastering the herbs that form the pair.", "Aplica los seis pasos: trabajo conjunto, aporte de cada hierba, fórmula, pista positiva, pista negativa y seguridad." if es else "Apply the six steps: combined job, each herb’s contribution, formula, positive clue, negative clue and safety.", "Una explicación completa de la pareja, no solo dos nombres." if es else "A complete explanation of the pair, not just two names."),
            ("Formula Composition", "Antes de intentar comparar muchas fórmulas." if es else "Before attempting to compare many formulas.", "Identifica patrón, estrategia, jerarquía Jun–Chen–Zuo–Shi, dosis relativa y preparación." if es else "Identify pattern, strategy, Jun–Chen–Zuo–Shi hierarchy, relative dosage and preparation.", "Un esquema que explique por qué cada ingrediente está presente." if es else "An outline explaining why each ingredient is present."),
            ("Formula Comparisons · Formula Families · Most Important Formulas", "Después de comprender la arquitectura de la fórmula." if es else "After understanding formula architecture.", "Compara fórmulas vecinas y localiza el ingrediente, patrón o contraindicación que cambia la respuesta." if es else "Compare neighboring formulas and locate the ingredient, pattern or contraindication that changes the answer.", "Una regla de decisión entre dos fórmulas cercanas." if es else "A decision rule between two similar formulas."),
            ("Safety Library · Herbal Incompatibilities", "Durante todos los bloques, no solamente al final." if es else "During every block, not only at the end.", "Añade a cada ficha una línea sobre dosis, procesamiento, embarazo, interacción, toxicidad u obsolescencia." if es else "Add one line to every note about dosage, processing, pregnancy, interaction, toxicity or obsolete status.", "Una decisión de seguridad: usar, modificar, evitar, sustituir o derivar." if es else "One safety decision: use, modify, avoid, substitute or refer."),
            ("Continuous Reader", "Cuando entres a cualquier grupo de tarjetas." if es else "Whenever you enter a card group.", "Lee hacia adelante dentro del mismo grupo y conserva el número de capítulo para no perder tu posición." if es else "Read forward within the same group and keep the chapter number so you do not lose your position.", "Un grupo terminado en orden, sin saltar entre páginas." if es else "One group completed in order without jumping between pages."),
        ]
        html += f'''<section class="guide-reading-flow" aria-label="{'Lectura guiada del módulo' if es else 'Guided module reading'}">'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">1</div><div><p class="guide-eyebrow">{'Punto de partida' if es else 'Starting point'}</p><h2>{'Si comienzas desde cero: cuatro conceptos' if es else 'If you are starting from zero: four concepts'}</h2><dl class="guide-definitions"><dt>{'Materia médica' if es else 'Materia medica'}</dt><dd>{'El estudio de cada sustancia medicinal individual: qué es, qué hace, cuándo se usa y cuándo no.' if es else 'The study of each individual medicinal substance: what it is, what it does, when it is used and when it is not.'}</dd><dt>Duì Yào (对药)</dt><dd>{'Una pareja de hierbas elegida porque juntas refuerzan, complementan, equilibran o dirigen una estrategia. No es una fórmula completa.' if es else 'A pair of herbs selected because together they reinforce, complement, balance or direct a strategy. It is not a complete formula.'}</dd><dt>{'Fórmula' if es else 'Formula'}</dt><dd>{'Una prescripción organizada de varias hierbas con jerarquía y una estrategia para un patrón definido.' if es else 'An organized prescription of multiple herbs with a hierarchy and a strategy for a defined pattern.'}</dd><dt>{'Seguridad' if es else 'Safety'}</dt><dd>{'Identidad, procesamiento, dosis, interacciones, embarazo, toxicidad, contraindicaciones y sustituciones.' if es else 'Identity, processing, dosage, interactions, pregnancy, toxicity, contraindications and substitutions.'}</dd></dl></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">2</div><div><p class="guide-eyebrow">{'Mapa vigente' if es else 'Current map'}</p><h2>{'Qué contiene cada apéndice y para qué sirve' if es else 'What each appendix contains and why it matters'}</h2><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Apéndice' if es else 'Appendix'}</th><th>{'Contenido' if es else 'Content'}</th><th>{'Qué debes aprender' if es else 'What to learn'}</th><th>{'Resultado esperado' if es else 'Expected result'}</th></tr></thead><tbody>{''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td><td>{d}</td></tr>' for a,b,c,d in appendix_rows)}</tbody></table></div></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">3</div><div><p class="guide-eyebrow">NCCAOM → NCBAHM</p><h2>{'Qué cambia en la preparación' if es else 'What changes in preparation'}</h2><p>{'La comparación muestra qué conocimientos conservar, qué contenido añadir y dónde redistribuir el tiempo de estudio para el alcance actual.' if es else 'The comparison shows what knowledge to retain, what content to add and where to redistribute study time for the current scope.'}</p><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Área' if es else 'Area'}</th><th>{'Preparación anterior' if es else 'Earlier preparation'}</th><th>{'Preparación actual NCBAHM' if es else 'Current NCBAHM preparation'}</th><th>{'Acción del alumno' if es else 'Student action'}</th></tr></thead><tbody>{''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td><td>{d}</td></tr>' for a,b,c,d in transition_rows)}</tbody></table></div></div></article>'''
        html += f'''<article class="guide-reading-step" id="appendix-a-study"><div class="guide-reading-step__number">4</div><div><p class="guide-eyebrow">Appendix A · {'Hierbas individuales' if es else 'Individual herbs'}</p><h2>{'Construye primero una base que permita decidir' if es else 'First build a foundation that supports decisions'}</h2><p>{'Para cada hierba aprende identidad y parte medicinal, categoría, naturaleza, sabor, canales, acciones, indicaciones, dosis, preparación y seguridad. Añade una frase de contraste: “La elijo en vez de una hierba parecida cuando aparece esta pista”.' if es else 'For every herb learn identity and medicinal part, category, nature, flavor, channels, actions, indications, dosage, preparation and safety. Add one contrast sentence: “I choose it instead of a similar herb when this clue appears.”'}</p><p><strong>{'Utilidad:' if es else 'Why this matters:'}</strong> {'sin esa base, Duì Yào se convierte en memorización de parejas y las fórmulas se convierten en listas sin mecanismo.' if es else 'without that foundation, Duì Yào becomes pair memorization and formulas become lists without mechanism.'}</p><p><a href="#appendix-a-current-roster"><strong>{'Consultar las 304 hierbas en el anexo ↓' if es else 'See all 304 herbs in the annex ↓'}</strong></a></p></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">5</div><div><p class="guide-eyebrow">Appendix B · Duì Yào</p><h2>{'Qué es Duì Yào y por qué aparece después de las hierbas' if es else 'What Duì Yào is and why it comes after herbs'}</h2><p>{'Duì Yào significa literalmente “medicinales emparejados”. Es la unidad intermedia entre una hierba individual y una fórmula completa. La pareja permite ver cómo dos funciones se refuerzan, se complementan, se equilibran o cambian de dirección al combinarse.' if es else 'Duì Yào literally means “paired medicinals.” It is the intermediate unit between an individual herb and a complete formula. The pair shows how two functions reinforce, complement, balance or redirect one another when combined.'}</p><p>{'No se estudia primero porque necesitas conocer el aporte individual antes de comprender la relación. Tampoco debes confundir una pareja con una prescripción completa: normalmente es un núcleo funcional dentro de una fórmula mayor.' if es else 'It is not studied first because you need to know each individual contribution before understanding the relationship. Do not confuse a pair with a complete prescription: it is usually a functional core inside a larger formula.'}</p><h3>{'Ejemplo: Má Huáng + Guì Zhī' if es else 'Example: Má Huáng + Guì Zhī'}</h3><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>Má Huáng</th><th>Guì Zhī</th><th>{'Trabajo conjunto' if es else 'Combined job'}</th><th>{'Pista de caso' if es else 'Case clue'}</th></tr></thead><tbody><tr><td>{'Abre con fuerza el Exterior, induce sudoración y difunde Qi de Pulmón.' if es else 'Strongly opens the Exterior, induces sweating and diffuses Lung Qi.'}</td><td>{'Calienta la capa nutritiva y muscular y apoya la liberación hacia afuera.' if es else 'Warms the nutritive and muscle layers and supports outward release.'}</td><td>{'Liberación potente de Viento-Frío Exterior por exceso; pareja característica de Má Huáng Tāng.' if es else 'Powerful release of excess Exterior Wind-Cold; a characteristic pair in Má Huáng Tāng.'}</td><td>{'Escalofríos, dolores corporales, ausencia de sudor y posible sibilancia; revisar riesgo cardiovascular de Má Huáng.' if es else 'Chills, body aches, absence of sweating and possible wheezing; screen Má Huáng cardiovascular risk.'}</td></tr></tbody></table></div></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">6</div><div><p class="guide-eyebrow">{'Método Duì Yào' if es else 'Duì Yào method'}</p><h2>{'Cómo dominar cada una de las 51 parejas' if es else 'How to master each of the 51 pairs'}</h2><ol><li>{'Nombra el trabajo conjunto en una sola frase.' if es else 'State the combined job in one sentence.'}</li><li>{'Explica qué aporta la primera hierba.' if es else 'Explain what the first herb contributes.'}</li><li>{'Explica qué aporta la segunda y en qué se diferencia.' if es else 'Explain what the second contributes and how it differs.'}</li><li>{'Identifica una fórmula representativa donde la pareja sea funcional.' if es else 'Identify a representative formula where the pair is functional.'}</li><li>{'Añade una pista que confirme la pareja y una que la descarte.' if es else 'Add one clue that confirms the pair and one that rules it out.'}</li><li>{'Cierra con dosis, preparación, interacción o contraindicación relevante.' if es else 'Finish with relevant dosage, preparation, interaction or contraindication.'}</li></ol><p><strong>{'Prueba de dominio:' if es else 'Mastery test:'}</strong> {'si solo recuerdas dos nombres, aún no dominas la pareja; debes poder explicar la relación.' if es else 'if you only remember two names, you do not yet master the pair; you must explain the relationship.'}</p></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">7</div><div><p class="guide-eyebrow">Appendix C · {'Fórmulas' if es else 'Formulas'}</p><h2>{'Pasa de la pareja a la arquitectura de la fórmula' if es else 'Move from the pair to formula architecture'}</h2><p>{'Una fórmula no es una suma de ingredientes. Tiene una estrategia y una jerarquía Jun–Chen–Zuo–Shi: jefe, adjunto, asistente y mensajero. Estudia qué patrón trata, cómo cada ingrediente sostiene la estrategia, qué modificación cambia la dirección y qué contraindicación obliga a descartarla.' if es else 'A formula is not a sum of ingredients. It has a strategy and a Jun–Chen–Zuo–Shi hierarchy: chief, deputy, assistant and envoy. Study the pattern it treats, how each ingredient supports the strategy, which modification changes direction and which contraindication rules it out.'}</p><p><strong>{'Pregunta útil:' if es else 'Useful question:'}</strong> {'¿qué ingrediente o pareja explica la diferencia entre esta fórmula y otra de la misma familia?' if es else 'which ingredient or pair explains the difference between this formula and another in the same family?'}</p></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">8</div><div><p class="guide-eyebrow">Appendix D · {'Seguridad' if es else 'Safety'}</p><h2>{'Qué no estudiar como tratamiento activo' if es else 'What not to study as an active treatment'}</h2><p>{'No memorices como opciones terapéuticas utilizables las nueve sustancias obsoletas: Xi Jiao, Hu Gu, Xiong Dan, Chuan Shan Jia, Guan Mu Tong, Guang Fang Ji, Ma Dou Ling, Zhu Sha y Ying Su Ke.' if es else 'Do not memorize the nine obsolete substances as usable therapeutic options: Xi Jiao, Hu Gu, Xiong Dan, Chuan Shan Jia, Guan Mu Tong, Guang Fang Ji, Ma Dou Ling, Zhu Sha and Ying Su Ke.'}</p><p>{'Sí debes reconocer su nombre, el motivo de seguridad o protección y la sustitución apropiada. Integra procesamiento, dosis, embarazo, toxicidad e interacciones durante el estudio de hierbas, parejas y fórmulas.' if es else 'You should still recognize each name, the safety or protection issue and the appropriate substitution. Integrate processing, dosage, pregnancy, toxicity and interactions while studying herbs, pairs and formulas.'}</p></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">9</div><div><p class="guide-eyebrow">{'Aplicación al examen' if es else 'Exam application'}</p><h2>{'Método para resolver una pregunta' if es else 'Method for solving a question'}</h2><ol><li>{'Identifica el patrón y el principio de tratamiento antes de mirar los nombres.' if es else 'Identify the pattern and treatment principle before looking at names.'}</li><li>{'Decide si la pregunta pide una hierba, una pareja, una fórmula o una decisión de seguridad.' if es else 'Decide whether the question asks for an herb, pair, formula or safety decision.'}</li><li>{'Compara temperatura, humedad/sequedad, localización y exceso/deficiencia.' if es else 'Compare temperature, moisture/dryness, location and excess/deficiency.'}</li><li>{'Busca la pista decisiva que separa las dos opciones más cercanas.' if es else 'Find the decisive clue separating the two closest options.'}</li><li>{'Haz una última comprobación de dosis, preparación, interacción, embarazo, toxicidad u obsolescencia.' if es else 'Make a final check for dosage, preparation, interaction, pregnancy, toxicity or obsolete status.'}</li></ol></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">10</div><div><p class="guide-eyebrow">{'Práctica dentro de AcupunctureTests' if es else 'Practice within AcupunctureTests'}</p><h2>{'Cómo recorrer los módulos sin perder el hilo' if es else 'How to move through the modules without losing the thread'}</h2><p>{'No tienes que abrir todos los módulos a la vez. Trabaja una categoría o un caso y haz que avance por la misma secuencia: hierba individual → comparación → Duì Yào → fórmula → seguridad. Los nombres de la primera columna son los módulos que encontrarás en AcupunctureTests.' if es else 'You do not need to open every module at once. Work with one category or case and move it through the same sequence: individual herb → comparison → Duì Yào → formula → safety. The first-column names are the modules you will find in AcupunctureTests.'}</p><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Módulo' if es else 'Module'}</th><th>{'Cuándo usarlo' if es else 'When to use it'}</th><th>{'Qué hacer' if es else 'What to do'}</th><th>{'Qué debes producir' if es else 'What you should produce'}</th></tr></thead><tbody>{''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td><td>{d}</td></tr>' for a,b,c,d in module_rows)}</tbody></table></div><p><strong>{'Regla de navegación:' if es else 'Navigation rule:'}</strong> {'termina el grupo que estás leyendo con Continuous Reader, anota el capítulo y solo entonces pasa al siguiente módulo de la secuencia.' if es else 'finish the group you are reading with Continuous Reader, note the chapter, and only then move to the next module in the sequence.'}</p></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">11</div><div><p class="guide-eyebrow">{'Ejemplo completo dentro del sitio' if es else 'Complete example within the site'}</p><h2>{'Cómo estudiaría Má Huáng, Guì Zhī y Má Huáng Tāng' if es else 'How I would study Má Huáng, Guì Zhī and Má Huáng Tāng'}</h2><ol><li><strong>Single Herbs Comparisons.</strong> {'Primero compararía Má Huáng con Guì Zhī. Escribiría esta regla: Má Huáng domina cuando hay Viento-Frío Exterior por exceso, ausencia de sudor y posible sibilancia; Guì Zhī adquiere especial importancia al armonizar las capas nutritiva y defensiva y en cuadros con sudoración espontánea.' if es else 'First I would compare Má Huáng with Guì Zhī. I would write this rule: Má Huáng dominates in excess Exterior Wind-Cold with absence of sweating and possible wheezing; Guì Zhī is especially important for harmonizing the nutritive and defensive layers and in presentations with spontaneous sweating.'}</li><li><strong>Duì Yào Pairs.</strong> {'Después explicaría la pareja: Má Huáng abre con fuerza el Exterior y difunde el Qi de Pulmón; Guì Zhī calienta, apoya la exteriorización y refuerza la liberación de Viento-Frío. Juntas forman un núcleo más potente que cualquiera de las dos por separado.' if es else 'Next I would explain the pair: Má Huáng strongly opens the Exterior and diffuses Lung Qi; Guì Zhī warms, supports outward movement and strengthens the release of Wind-Cold. Together they form a more powerful core than either herb alone.'}</li><li><strong>Formula Composition.</strong> {'Luego reconstruiría Má Huáng Tāng: Má Huáng como jefe; Guì Zhī como adjunto; Xìng Rén como asistente que desciende el Qi de Pulmón; Gān Cǎo como mensajero que armoniza y modera.' if es else 'Then I would reconstruct Má Huáng Tāng: Má Huáng as chief; Guì Zhī as deputy; Xìng Rén as assistant that descends Lung Qi; Gān Cǎo as envoy that harmonizes and moderates.'}</li><li><strong>Formula Comparisons.</strong> {'La compararía con Guì Zhī Tāng. La pista decisiva sería exceso con ausencia de sudor para Má Huáng Tāng frente a deficiencia del Exterior, sudoración espontánea y aversión al viento para Guì Zhī Tāng.' if es else 'I would compare it with Guì Zhī Tāng. The decisive clue would be excess with absence of sweating for Má Huáng Tāng versus Exterior deficiency, spontaneous sweating and aversion to wind for Guì Zhī Tāng.'}</li><li><strong>Safety Library.</strong> {'Antes de cerrar revisaría dosis, procesamiento e idoneidad de Má Huáng, especialmente antecedentes cardiovasculares, hipertensión, estimulantes concomitantes y otras contraindicaciones pertinentes.' if es else 'Before finishing I would review Má Huáng dosage, processing and suitability, especially cardiovascular history, hypertension, concurrent stimulants and other relevant contraindications.'}</li><li><strong>{'Comprobación final.' if es else 'Final check.'}</strong> {'Respondería un caso sin mirar las notas y justificaría en voz alta patrón, elección, jerarquía de ingredientes y seguridad. Si no puedo explicar una de esas cuatro partes, regreso únicamente al módulo correspondiente.' if es else 'I would answer one case without looking at notes and justify aloud the pattern, choice, ingredient hierarchy and safety. If I cannot explain one of those four parts, I return only to the corresponding module.'}</li></ol><p><strong>{'Producto de esta sesión:' if es else 'Output from this session:'}</strong> {'una regla de contraste entre dos hierbas, una explicación Duì Yào, un mapa de fórmula, una comparación entre fórmulas y una decisión de seguridad.' if es else 'one contrast rule between two herbs, one Duì Yào explanation, one formula map, one formula comparison and one safety decision.'}</p></div></article>'''
        html += f'''<article class="guide-reading-step"><div class="guide-reading-step__number">12</div><div><p class="guide-eyebrow">{'Rutina repetible' if es else 'Repeatable routine'}</p><h2>{'Una sesión de 45–60 minutos en AcupunctureTests' if es else 'A 45–60 minute AcupunctureTests session'}</h2><ol><li><strong>10 {'minutos' if es else 'minutes'}:</strong> {'repasa tres hierbas de una misma categoría y di su pista distintiva.' if es else 'review three herbs from the same category and state each distinguishing clue.'}</li><li><strong>15 {'minutos' if es else 'minutes'}:</strong> {'lee en orden un grupo de Single Herbs Comparisons con Continuous Reader y redacta tres reglas de contraste.' if es else 'read one Single Herbs Comparisons group in order with Continuous Reader and write three contrast rules.'}</li><li><strong>10 {'minutos' if es else 'minutes'}:</strong> {'estudia una pareja en Duì Yào Pairs y explica el aporte de cada componente.' if es else 'study one pair in Duì Yào Pairs and explain each component’s contribution.'}</li><li><strong>15 {'minutos' if es else 'minutes'}:</strong> {'reconstruye una fórmula en Formula Composition y compárala con su vecina más parecida.' if es else 'reconstruct one formula in Formula Composition and compare it with its closest neighbor.'}</li><li><strong>5 {'minutos' if es else 'minutes'}:</strong> {'añade una comprobación de Safety Library o Herbal Incompatibilities.' if es else 'add one Safety Library or Herbal Incompatibilities check.'}</li><li><strong>5 {'minutos' if es else 'minutes'}:</strong> {'resuelve un caso o explica el recorrido completo sin consultar las tarjetas.' if es else 'solve one case or explain the full sequence without consulting the cards.'}</li></ol><p>{'Al día siguiente no reinicies todo: comienza intentando recuperar de memoria los cinco productos de la sesión anterior y usa el módulo específico solo para corregir el punto débil.' if es else 'The next day, do not restart everything: begin by retrieving the five outputs from the prior session from memory and use only the specific module needed to correct the weak point.'}</p></div></article>'''
        html += f'''<article class="guide-reading-step guide-reading-step--last"><div class="guide-reading-step__number">13</div><div><p class="guide-eyebrow">{'Prioridades' if es else 'Priorities'}</p><h2>{'En qué hacer más énfasis' if es else 'Where to place more emphasis'}</h2><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Bloque' if es else 'Block'}</th><th>{'Debes dominar' if es else 'You must master'}</th><th>{'No es suficiente' if es else 'Not sufficient'}</th></tr></thead><tbody>{''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td></tr>' for a,b,c in priority_rows)}</tbody></table></div><p><strong>{'Meta final:' if es else 'Final goal:'}</strong> {'distinguir opciones parecidas, explicar la función de cada componente, seleccionar y modificar una fórmula desde el patrón y detectar una elección insegura u obsoleta.' if es else 'distinguish similar options, explain each component’s role, select and modify a formula from the pattern, and detect an unsafe or obsolete choice.'}</p></div></article></section>'''
    else:
        html += '<div class="guide-grid">'
        for number, heading, rows in cards:
            html += f'<article class="guide-card"><p class="guide-eyebrow">{number} · {"Paso" if es else "Step"}</p><h2>{heading}</h2><ul>' + ''.join(f'<li>{escape(x)}</li>' for x in rows) + '</ul></article>'
        html += '</div>'
    audit = AUDITS[board["slug"]]
    audit_heading = ("Comprueba lo que ya puedes hacer" if es else "Check what you can already do") if herbal else ("Auditoría práctica del Board" if es else "Practical Board audit")
    audit_intro = ("No marques un bloque como terminado solo por haber leído esta guía. Márcalo cuando puedas aplicar el conocimiento a una pregunta clínica y explicar por qué las otras opciones son incorrectas." if es else "Do not mark a block complete only because you read this guide. Mark it when you can apply the knowledge to a clinical question and explain why the other options are wrong.") if herbal else ("Marca un bloque como cubierto solo cuando puedas resolverlo dentro de un caso, no solamente reconocer el término." if es else "Mark a block covered only when you can solve it inside a case, not merely recognize the term.")
    html += f'''<section class="guide-section"><p class="guide-eyebrow">{'Control de progreso' if herbal and es else 'Progress check' if herbal else 'Control de cobertura' if es else 'Coverage control'}</p><h2>{audit_heading}</h2><p>{audit_intro}</p><div class="guide-flow{' guide-flow--linear' if herbal else ''}">'''
    for en_label, es_label, en_body, es_body in audit:
        status_label = ("Debes poder" if es else "You can") if herbal else ("Verificar" if es else "Verify")
        html += f'''<article class="guide-flow__item"><span class="guide-status">{status_label}</span><h3>{escape(es_label if es else en_label)}</h3><p>{escape(es_body if es else en_body)}</p></article>'''
    html += '</div></section>'
    if herbal:
        html += appendix_a_roster(es)
        html += f'''<section class="guide-section"><p class="guide-eyebrow">{'Cierre del documento' if es else 'Document close'}</p><h2>{'Fuente y control de versión' if es else 'Source and version control'}</h2><p>{'El alcance vigente publicado por NCBAHM controla la preparación. Antes del examen confirma la fecha efectiva del temario y de los Apéndices A–D.' if es else 'The current scope published by NCBAHM controls preparation. Before the exam, confirm the effective date of the outline and Appendices A–D.'}</p><p class="guide-source"><a href="{CH}" target="_blank" rel="noopener">{CH}</a></p></section>'''
    else:
        html += f'''<section class="guide-section"><h2>{'Recursos recomendados' if es else 'Recommended resources'}</h2><div class="guide-resource-list">'''
        for en_label, es_label, en_href, es_href in RESOURCES[board["slug"]]:
            href = es_href if es else en_href
            external = href.startswith("http")
            html += f'''<a class="guide-resource" href="{href}"{' target="_blank" rel="noopener"' if external else ''}><span>{escape(es_label if es else en_label)}</span><strong>→</strong></a>'''
        html += '</div></section>'
        html += f'''<section class="guide-section"><h2>{'Fuente y control de versión' if es else 'Source and version control'}</h2><p>{'Consulta la publicación oficial antes de cambiar el plan de estudio. La fecha de revisión de esta página no convierte el material educativo en una publicación del Board.' if es else 'Check the official publication before changing the study plan. This page’s review date does not make the educational material a Board publication.'}</p><a class="guide-button guide-button--outline" href="{source}" target="_blank" rel="noopener">{'Abrir fuente oficial' if es else 'Open official source'} ↗</a></section>'''
    return html + foot(es, returnscript=herbal)

def herbal_cards(lang):
    es = lang == "es"
    suffix = "-es" if es else ""
    alt = "chinese-herbal-medicine-cards.html" if es else "chinese-herbal-medicine-cards-es.html"
    html = top(lang, "Tres tarjetas de Medicina Herbal China" if es else "Three Chinese Herbal Medicine Cards", alt)
    html += f'''<section class="guide-hero"><p class="guide-eyebrow">{'Medicina Herbal China · 3 tarjetas' if es else 'Chinese Herbal Medicine · 3 cards'}</p><h1>{'Listados y análisis NCBAHM' if es else 'NCBAHM rosters and analysis'}</h1><p>{'Una entrada para las hierbas, otra para las fórmulas y una tercera para convertir el temario vigente en un plan de estudio.' if es else 'One entry for herbs, one for formulas, and a third that turns the current outline into a study plan.'}</p><div class="guide-actions guide-hero__actions"><a class="guide-button guide-button--outline" href="chinese-herbal-medicine{suffix}.html">{'← Regresar a la ruta de Medicina Herbal' if es else '← Back to the Herbal Medicine route'}</a></div></section><div class="guide-alert"><strong>NCBAHM</strong> — {'National Certification Board for Acupuncture and Herbal Medicine, antes NCCAOM. Usa NCBAHM como la sigla oficial vigente.' if es else 'National Certification Board for Acupuncture and Herbal Medicine, formerly NCCAOM. Use NCBAHM as the current official acronym.'}</div><div class="guide-grid">'''
    herb_categories_es = ["Liberar el Exterior", "Limpiar Calor", "Drenar hacia abajo", "Drenar Humedad", "Disipar Viento-Humedad", "Transformar Flema y aliviar tos", "Transformar Humedad", "Reducir estancamiento de alimentos", "Regular Qi", "Regular Sangre", "Calentar el Interior", "Tonificar", "Estabilizar y astringir", "Calmar el Shen", "Abrir orificios", "Extinguir Viento", "Expulsar parásitos", "Uso externo"]
    herb_categories_en = ["Release the Exterior", "Clear Heat", "Drain Downward", "Drain Dampness", "Dispel Wind-Damp", "Transform Phlegm and relieve cough", "Transform Dampness", "Reduce Food Stagnation", "Regulate Qi", "Regulate Blood", "Warm the Interior", "Tonify", "Stabilize and Astringe", "Calm the Spirit", "Open the Orifices", "Extinguish Wind", "Expel Parasites", "External Use"]
    formula_categories_es = ["Liberar Exterior", "Limpiar Calor", "Drenar hacia abajo", "Armonizar", "Drenar Humedad", "Humedecer Sequedad", "Calentar Interior", "Tonificar", "Regular Qi", "Regular Sangre", "Estabilizar y astringir", "Calmar el Shen", "Expulsar Viento", "Abrir orificios", "Transformar Flema", "Reducir alimentos", "Expulsar parásitos"]
    formula_categories_en = ["Release the Exterior", "Clear Heat", "Drain Downward", "Harmonize", "Drain Dampness", "Moisten Dryness", "Warm the Interior", "Tonify", "Regulate Qi", "Regulate Blood", "Stabilize and Astringe", "Calm the Spirit", "Expel Wind", "Open the Orifices", "Transform Phlegm", "Reduce Food Stagnation", "Expel Parasites"]
    herbs = herb_categories_es if es else herb_categories_en
    formulas = formula_categories_es if es else formula_categories_en
    herb_comparison = [
        ("Qué continúa" if es else "What continues", "Conserva la base de materia médica: categoría, naturaleza, sabor, canales, acciones e indicaciones." if es else "Keep the materia medica foundation: category, nature, flavor, channels, actions and indications.", "Estudia las hierbas incluidas en el Apéndice A vigente y aplícalas a patrones y decisiones clínicas." if es else "Study the herbs in the current Appendix A and apply them to patterns and clinical decisions."),
        ("Qué no estudiar como opción activa" if es else "What not to study as an active option", "No dediques tiempo a memorizar como tratamientos utilizables las sustancias que ahora se clasifican como obsoletas." if es else "Do not spend time memorizing substances now classified as obsolete as usable treatments.", "Xi Jiao, Hu Gu, Xiong Dan, Chuan Shan Jia, Guan Mu Tong, Guang Fang Ji, Ma Dou Ling, Zhu Sha y Ying Su Ke: reconócelas solo por su estatus, riesgo y sustitución en el Apéndice D." if es else "Xi Jiao, Hu Gu, Xiong Dan, Chuan Shan Jia, Guan Mu Tong, Guang Fang Ji, Ma Dou Ling, Zhu Sha and Ying Su Ke: recognize them for status, risk and substitution in Appendix D."),
        ("Qué estudiar ahora" if es else "What to study now", "No limites la preparación a recordar hierbas individuales por nombre o categoría." if es else "Do not limit preparation to recalling individual herbs by name or category.", "A: hierbas individuales · B: 51 parejas Duì Yào · C: fórmulas · D: sustancias obsoletas y sustitutos." if es else "A: individual herbs · B: 51 Duì Yào pairs · C: formulas · D: obsolete substances and substitutes."),
        ("Dónde hacer más énfasis" if es else "Where to place more emphasis", "Usa la memorización como base, no como meta final." if es else "Use memorization as a foundation, not the final goal.", "Prioriza diferencias entre hierbas parecidas, parejas Duì Yào, dosis, preparación, toxicidad, embarazo, interacciones, contraindicaciones y sustitutos." if es else "Prioritize distinctions between similar herbs, Duì Yào pairs, dosage, preparation, toxicity, pregnancy, interactions, contraindications and substitutes."),
    ]
    herb_table = ''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td></tr>' for a,b,c in herb_comparison)
    html += f'''<article class="guide-card"><p class="guide-eyebrow">{'Tarjeta 1 · Apéndice A' if es else 'Card 1 · Appendix A'}</p><h2>{'Nuevo listado de hierbas' if es else 'Current herb roster'}</h2><p>{'Usa esta comparación para decidir qué mantener, qué dejar de estudiar como opción terapéutica activa y dónde concentrar tu preparación para NCBAHM.' if es else 'Use this comparison to decide what to retain, what to stop studying as an active therapeutic option and where to concentrate your NCBAHM preparation.'}</p><h3>{'Cambio de enfoque: NCCAOM → NCBAHM' if es else 'Change in focus: NCCAOM → NCBAHM'}</h3><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Decisión de estudio' if es else 'Study decision'}</th><th>{'Base que conservas' if es else 'Foundation to retain'}</th><th>{'Preparación actual NCBAHM' if es else 'Current NCBAHM preparation'}</th></tr></thead><tbody>{herb_table}</tbody></table></div><div class="guide-tags">{''.join(f'<span class="guide-tag">{escape(x)}</span>' for x in herbs)}</div><div class="guide-card__meta">{'Las etiquetas verdes organizan el repaso por categorías. El alcance que debes dominar se estudia con los Apéndices A–D: no conviertas una sustancia obsoleta en opción de tratamiento, pero sí aprende a reconocerla y sustituirla con seguridad.' if es else 'The green labels organize review by category. Study the required scope through Appendices A–D: do not treat an obsolete substance as a treatment option, but do learn to recognize and replace it safely.'}</div><a class="guide-button" href="../comparisons/index{suffix}.html">{'Abrir índice de hierbas' if es else 'Open herb index'} →</a><a class="guide-button guide-button--outline" href="../comparisons/secondary-actions{suffix}.html">{'Acciones secundarias' if es else 'Secondary actions'} →</a></article>'''
    formula_comparison = [
        ("Qué continúa" if es else "What continues", "Conserva el reconocimiento del nombre, la categoría, la función principal y el patrón de cada fórmula." if es else "Keep recognition of each formula's name, category, primary function and pattern.", "Domina las fórmulas incluidas en el Apéndice C vigente." if es else "Master the formulas included in the current Appendix C."),
        ("Qué no priorizar" if es else "What not to prioritize", "No centres el estudio en acumular nombres o traducciones de memoria." if es else "Do not center study on accumulating names or translations from memory.", "No dediques tiempo principal de examen a una fórmula ausente del Apéndice C vigente; consérvala solo como ampliación clínica o del curso." if es else "Do not devote primary exam time to a formula absent from the current Appendix C; retain it only as clinical or course enrichment."),
        ("Qué estudiar ahora" if es else "What to study now", "Usa el nombre y la categoría como punto de entrada." if es else "Use the name and category as the entry point.", "Aprende ingredientes, jerarquía Jun–Chen–Zuo–Shi, acciones, indicaciones, modificaciones, contraindicaciones y seguridad." if es else "Learn ingredients, Jun–Chen–Zuo–Shi hierarchy, actions, indications, modifications, contraindications and safety."),
        ("Dónde hacer más énfasis" if es else "Where to place more emphasis", "Repasa familias de fórmulas para reconocer su estructura común." if es else "Review formula families to recognize their shared structure.", "Practica la elección entre fórmulas cercanas, el ingrediente que cambia la estrategia, la modificación según el paciente y las contraindicaciones." if es else "Practice choosing between similar formulas, the ingredient that changes the strategy, patient-based modification and contraindications."),
    ]
    formula_table = ''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td></tr>' for a,b,c in formula_comparison)
    html += f'''<article class="guide-card"><p class="guide-eyebrow">{'Tarjeta 2 · Apéndice C' if es else 'Card 2 · Appendix C'}</p><h2>{'Nuevo listado de fórmulas' if es else 'Current formula roster'}</h2><p>{'Usa esta comparación para redistribuir el tiempo de estudio: conserva la base aprendida y dedica la práctica principal a las fórmulas y competencias del alcance NCBAHM actual.' if es else 'Use this comparison to redistribute study time: retain the foundation already learned and devote primary practice to formulas and competencies in the current NCBAHM scope.'}</p><h3>{'Cambio de enfoque: NCCAOM → NCBAHM' if es else 'Change in focus: NCCAOM → NCBAHM'}</h3><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Decisión de estudio' if es else 'Study decision'}</th><th>{'Base que conservas' if es else 'Foundation to retain'}</th><th>{'Preparación actual NCBAHM' if es else 'Current NCBAHM preparation'}</th></tr></thead><tbody>{formula_table}</tbody></table></div><div class="guide-tags">{''.join(f'<span class="guide-tag">{escape(x)}</span>' for x in formulas)}</div><div class="guide-card__meta">{'Las etiquetas verdes sirven para organizar las familias. Para el examen, prioriza las fórmulas del Apéndice C y conviértelas en decisiones clínicas, no en una lista aislada de nombres.' if es else 'The green labels organize formula families. For the exam, prioritize Appendix C formulas and turn them into clinical decisions rather than an isolated list of names.'}</div><a class="guide-button" href="../comparisons/most-important-formulas{suffix}.html">{'Abrir 85 fórmulas' if es else 'Open 85 formulas'} →</a><a class="guide-button guide-button--outline" href="../comparisons/formulas{suffix}.html">{'Abrir comparaciones' if es else 'Open comparisons'} →</a></article>'''
    analysis_rows = [
        ("I", "Materia medica y fórmulas" if es else "Materia medica and formulas", "Reconocer no basta: relacionar propiedades, función y patrón." if es else "Recognition is not enough: connect properties, function and pattern."),
        ("II", "Seguridad y dispensación" if es else "Safety and dispensing", "Procesamiento, dosis, toxicidad, interacciones, embarazo, control de calidad del producto herbal y sustancias obsoletas." if es else "Processing, dosage, toxicity, interactions, pregnancy, herbal product quality control and obsolete substances."),
        ("III", "Planificación del tratamiento" if es else "Treatment planning", "Seleccionar, combinar, modificar, sustituir, monitorizar y derivar según la evaluación." if es else "Select, combine, modify, substitute, monitor and refer from the patient assessment."),
    ]
    html += f'''<article class="guide-card guide-card--wide guide-card--purple"><p class="guide-eyebrow">{'Tarjeta 3 · Análisis' if es else 'Card 3 · Analysis'}</p><h2>{'Cómo leer el guideline actual' if es else 'How to read the current guideline'}</h2><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>{'Bloque' if es else 'Block'}</th><th>{'Responsabilidad' if es else 'Responsibility'}</th><th>{'Aplicación al estudio' if es else 'Study application'}</th></tr></thead><tbody>{''.join(f'<tr><th>{a}</th><td>{b}</td><td>{c}</td></tr>' for a,b,c in analysis_rows)}</tbody></table></div><p><strong>{'Cambio clave:' if es else 'Key change:'}</strong> {'no necesitas empezar de cero. Conserva la materia médica y las fórmulas que continúan vigentes, reorganiza el repaso según los Apéndices A–D y deja de usar las sustancias obsoletas como respuestas terapéuticas.' if es else 'you do not need to start over. Keep the materia medica and formulas that remain current, reorganize review around Appendices A–D, and stop using obsolete substances as therapeutic answers.'}</p><p><strong>{'Prioridad:' if es else 'Priority:'}</strong> {'después de reconocer nombres y categorías, dedica más práctica a comparar opciones cercanas, elegir según el patrón, ajustar la fórmula y resolver seguridad, dosis, interacciones y contraindicaciones.' if es else 'after recognizing names and categories, devote more practice to comparing close options, selecting by pattern, adjusting the formula, and solving safety, dosage, interaction and contraindication questions.'}</p><a class="guide-button guide-button--outline" href="{OFFICIAL}" target="_blank" rel="noopener">{'Verificar publicación oficial vigente' if es else 'Verify current official publication'} ↗</a></article></div>'''
    return html + foot(es)

def crosswalk(lang):
    es = lang == "es"
    suffix = "-es" if es else ""
    alternate = "nccaom-ncbahm-crosswalk.html" if es else "nccaom-ncbahm-crosswalk-es.html"
    html = top(lang, "Crosswalk NCCAOM a NCBAHM" if es else "NCCAOM to NCBAHM Crosswalk", alternate)
    html += f'''<section class="guide-hero"><p class="guide-eyebrow">{'Ajuste del plan de estudio' if es else 'Study plan adjustment'}</p><h1>NCCAOM → NCBAHM</h1><p>{'Una guía para saber qué conocimientos conservar, qué dejar de estudiar como contenido activo y dónde aumentar la práctica para el Board actual.' if es else 'A guide to what knowledge to retain, what to stop studying as active content and where to increase practice for the current Board.'}</p><div class="guide-actions guide-hero__actions"><a class="guide-button guide-button--outline" href="chinese-herbal-medicine{suffix}.html">{'← Regresar a la ruta de Medicina Herbal' if es else '← Back to the Herbal Medicine route'}</a><a class="guide-button guide-button--outline" href="chinese-herbal-medicine-cards{suffix}.html">{'← Volver a las 3 tarjetas' if es else '← Back to the 3 cards'}</a></div></section><div class="guide-alert"><strong>{'Objetivo:' if es else 'Goal:'}</strong> {'reorganizar tu preparación alrededor del alcance NCBAHM actual sin perder los fundamentos que siguen siendo aplicables.' if es else 'reorganize your preparation around the current NCBAHM scope without losing foundations that still apply.'}</div>'''
    levels = [
        ("1", "Estudia el alcance vigente" if es else "Study the current scope", "Empieza por los temas y apéndices NCBAHM correspondientes a tu Board; estos definen el contenido que debes dominar ahora." if es else "Begin with the NCBAHM topics and appendices for your Board; these define the content to master now."),
        ("2", "Conserva la base aplicable" if es else "Retain applicable foundations", "Mantén los conceptos, hierbas y fórmulas que continúan en el alcance; no repitas desde cero lo que ya dominas." if es else "Keep concepts, herbs and formulas that remain in scope; do not restart material you already master."),
        ("3", "Redirige la práctica" if es else "Redirect practice", "Dedica más preguntas a comparación, selección clínica, seguridad y los contenidos nuevos o reorganizados." if es else "Devote more questions to comparison, clinical selection, safety and content that is new or reorganized."),
    ]
    html += '<div class="guide-grid">'
    for number, title, body in levels:
        html += f'''<article class="guide-card"><p class="guide-eyebrow">{'Nivel' if es else 'Level'} {number}</p><h2>{title}</h2><p>{body}</p></article>'''
    html += '</div>'
    board_rows = [
        ("Foundations of Oriental Medicine", "Teoría, diagnóstico, patrones y principios de tratamiento." if es else "Theory, diagnosis, patterns and treatment principles.", "Priorizar diferenciación de patrones, principio de tratamiento y aplicación en casos; no estudiar teoría como definiciones aisladas." if es else "Prioritize pattern differentiation, treatment principle and case application; do not study theory as isolated definitions."),
        ("Acupuncture with Point Location", "Temario vigente desde el 1 de septiembre de 2026: 15% localización, 15% seguridad, 40% planificación y 30% técnicas." if es else "Outline effective September 1, 2026: 15% location, 15% safety, 40% planning and 30% techniques.", "Usar esos pesos para distribuir práctica y simulacros." if es else "Use those weights to distribute practice and mock exams."),
        ("Chinese Herbal Medicine", "Apéndices A: hierbas, B: 51 Duì Yào, C: fórmulas y D: sustancias obsoletas/sustituciones." if es else "Appendices A: herbs, B: 51 Duì Yào, C: formulas and D: obsolete substances/substitutions.", "Dar más práctica a comparación, selección, modificación, dosis y seguridad; no usar sustancias obsoletas como tratamientos activos." if es else "Give more practice to comparison, selection, modification, dosage and safety; do not use obsolete substances as active treatments."),
        ("Biomedicine", "Ciencias biomédicas, evaluación, diagnóstico, tratamiento, banderas rojas y derivación." if es else "Biomedical sciences, assessment, diagnosis, treatment, red flags and referral.", "Priorizar reconocimiento de urgencias, decisiones de derivación y aplicación clínica sobre memorización aislada." if es else "Prioritize emergency recognition, referral decisions and clinical application over isolated memorization."),
    ]
    html += f'''<section class="guide-section"><p class="guide-eyebrow">{'Mapa por Board' if es else 'Board map'}</p><h2>{'Dónde concentrar la preparación' if es else 'Where to concentrate preparation'}</h2><div class="guide-table-wrap"><table class="guide-table"><thead><tr><th>Board</th><th>{'Contenido actual' if es else 'Current content'}</th><th>{'Énfasis de estudio' if es else 'Study emphasis'}</th></tr></thead><tbody>'''
    for board, scope, action in board_rows:
        html += f'<tr><th>{board}</th><td>{scope}</td><td>{action}</td></tr>'
    html += '</tbody></table></div></section>'
    confirmed = [
        "La sigla vigente es NCBAHM; NCCAOM queda como referencia histórica." if es else "The current acronym is NCBAHM; NCCAOM remains a historical reference.",
        "Herbal Medicine usa la estructura de Apéndices A–D y Appendix B contiene 51 parejas Duì Yào." if es else "Herbal Medicine uses the Appendix A–D structure and Appendix B contains 51 Duì Yào pairs.",
        "Appendix D separa nueve sustancias obsoletas que deben reconocerse por seguridad y sustitución, no como opciones terapéuticas activas." if es else "Appendix D separates nine obsolete substances to recognize for safety and substitution, not as active therapeutic options.",
        "El nuevo temario ACPL entra en vigor el 1 de septiembre de 2026 y publica cuatro pesos explícitos." if es else "The new ACPL outline takes effect September 1, 2026 and publishes four explicit weights.",
    ]
    boundaries = [
        "247 notas comparativas no significan 247 hierbas oficiales." if es else "247 comparative notes do not mean 247 official herbs.",
        "110 comparaciones de fórmulas no significan 110 fórmulas oficiales." if es else "110 formula comparisons do not mean 110 official formulas.",
        "85 resúmenes de fórmulas indican volumen de práctica, no el número de fórmulas exigidas por el Board." if es else "85 formula summaries indicate practice volume, not the number of formulas required by the Board.",
        "Una variante de pinyin, sinónimo o forma procesada no constituye automáticamente una adición o eliminación." if es else "A pinyin variant, synonym or processed form is not automatically an addition or removal.",
    ]
    html += f'''<div class="guide-grid"><article class="guide-card"><p class="guide-eyebrow">{'Cambios que afectan el estudio' if es else 'Changes that affect study'}</p><h2>{'Qué debes incorporar al plan' if es else 'What to add to the plan'}</h2><ul>{''.join(f'<li>{x}</li>' for x in confirmed)}</ul></article><article class="guide-card"><p class="guide-eyebrow">{'Uso de las prácticas' if es else 'Using practice resources'}</p><h2>{'No confundir cantidad con alcance' if es else 'Do not confuse quantity with scope'}</h2><ul>{''.join(f'<li>{x}</li>' for x in boundaries)}</ul></article></div>'''
    steps = [
        ("1", "Registrar edición y fecha" if es else "Record edition and date"),
        ("2", "Normalizar nombre, identidad y parte" if es else "Normalize name, identity and part"),
        ("3", "Clasificar: retenida, renombrada, nueva, retirada u obsoleta" if es else "Classify: retained, renamed, added, removed or obsolete"),
        ("4", "Separar alcance de examen, riesgo clínico y legalidad" if es else "Separate exam scope, clinical risk and legality"),
        ("5", "Publicar la fuente junto al resultado" if es else "Publish the source beside the result"),
    ]
    html += f'''<section class="guide-section"><p class="guide-eyebrow">{'Protocolo' if es else 'Protocol'}</p><h2>{'Cómo reconciliar los dos listados' if es else 'How to reconcile the two rosters'}</h2><div class="guide-flow">{''.join(f'<article class="guide-flow__item"><span class="guide-status">{number}</span><h3>{label}</h3></article>' for number, label in steps)}</div><div class="guide-actions guide-actions--section"><a class="guide-button" href="chinese-herbal-medicine-cards{'-es' if es else ''}.html">{'Abrir comparación de hierbas y fórmulas' if es else 'Open herb and formula comparison'} →</a><a class="guide-button guide-button--outline" href="../comparisons/safety-obsolete-prohibited-substances{'-es' if es else ''}.html">{'Revisar sustancias obsoletas' if es else 'Review obsolete substances'} →</a></div></section>'''
    return html + foot(es)

def hub(lang):
    es = lang == "es"
    suffix = "-es" if es else ""
    alternate = "board-guidelines.html" if es else "board-guidelines-es.html"
    css = "guidelines/guidelines.css?v=20261027-3"
    html = f'''<!doctype html><html lang="{lang}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="{'Guías de preparación por Board' if es else 'Board preparation guidelines'}"><title>{'Guías de Board' if es else 'Board Guidelines'} | AcupunctureTests</title><link rel="alternate" hreflang="{'en' if es else 'es'}" href="{alternate}"><link rel="stylesheet" href="{css}"></head><body><header class="guide-topbar"><div class="guide-shell guide-topbar__inner"><span class="guide-brand">☯ AcupunctureTests</span><div class="guide-actions"><a class="guide-button guide-button--outline" href="{alternate}">{'English' if es else 'Español'}</a><a class="guide-button guide-button--outline" href="/my/">← Dashboard</a></div></div></header><main class="guide-shell"><section class="guide-hero"><p class="guide-eyebrow">NCBAHM · {'Centro independiente' if es else 'Independent hub'}</p><h1>{'Guidelines por Board' if es else 'Guidelines by Board'}</h1><p>{'Abre la guía del examen que estás preparando. Cada página separa el alcance oficial, el método de estudio y la auditoría de cobertura.' if es else 'Open the guideline for the exam you are preparing. Each page separates official scope, study method and coverage audit.'}</p></section><div class="guide-alert"><strong>{'Control de versión:' if es else 'Version control:'}</strong> {'Revisado el 27 de octubre de 2026. Antes del examen, confirma siempre la versión y fecha efectiva en NCBAHM.' if es else 'Reviewed October 27, 2026. Before the exam, always confirm the version and effective date with NCBAHM.'}</div><div class="guide-grid">'''
    for board in BOARDS:
        title = board["es" if es else "en"]
        summary = board["summary_es" if es else "summary_en"]
        html += f'''<article class="guide-card"><p class="guide-eyebrow">{'Guía de examen' if es else 'Exam guideline'}</p><h2>{escape(title)}</h2><p>{escape(summary)}</p><a class="guide-button" href="guidelines/{board['slug']}{suffix}.html">{'Abrir guideline' if es else 'Open guideline'} →</a></article>'''
    html += f'''<article class="guide-card guide-card--wide"><p class="guide-eyebrow">{'Transición de contenido' if es else 'Content transition'}</p><h2>NCCAOM → NCBAHM Crosswalk</h2><p>{'Distingue cambios confirmados, fuentes históricas y recursos educativos antes de comparar los listados.' if es else 'Separate confirmed changes, historical sources and educational resources before comparing rosters.'}</p><a class="guide-button" href="guidelines/nccaom-ncbahm-crosswalk{suffix}.html">{'Abrir crosswalk' if es else 'Open crosswalk'} →</a></article>'''
    html += f'''<article class="guide-card guide-card--wide guide-card--purple"><p class="guide-eyebrow">{'Requisito adicional de seguridad' if es else 'Additional safety requirement'}</p><h2>Clean Needle Technique</h2><p>{'Se mantiene visible junto a la preparación, pero no se presenta como un quinto examen NCBAHM. La elegibilidad y la certificación deben comprobarse con la entidad que administre el requisito vigente.' if es else 'It remains visible beside Board preparation, but is not presented as a fifth NCBAHM examination. Eligibility and certification must be confirmed with the organization administering the current requirement.'}</p><a class="guide-button guide-button--outline" href="/blocks/myprogress/study-guide.php?area=cleanneedle">{'Abrir recursos CNT' if es else 'Open CNT resources'} →</a></article></div>'''
    return html + foot(es)

def main():
    OUT.mkdir(parents=True, exist_ok=True)
    (ROOT / "study-guide" / "board-guidelines.html").write_text(hub("en"), encoding="utf-8")
    (ROOT / "study-guide" / "board-guidelines-es.html").write_text(hub("es"), encoding="utf-8")
    for board in BOARDS:
        (OUT / f'{board["slug"]}.html').write_text(board_page(board, "en"), encoding="utf-8")
        (OUT / f'{board["slug"]}-es.html').write_text(board_page(board, "es"), encoding="utf-8")
    (OUT / "nccaom-ncbahm-crosswalk.html").write_text(crosswalk("en"), encoding="utf-8")
    (OUT / "nccaom-ncbahm-crosswalk-es.html").write_text(crosswalk("es"), encoding="utf-8")
    (OUT / "chinese-herbal-medicine-cards.html").write_text(herbal_cards("en"), encoding="utf-8")
    (OUT / "chinese-herbal-medicine-cards-es.html").write_text(herbal_cards("es"), encoding="utf-8")

if __name__ == "__main__":
    main()
