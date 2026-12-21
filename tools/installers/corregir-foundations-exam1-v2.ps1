param(
    [string]$Original,
    [string]$Destination
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

if (-not $Original) {
    $explorerFolders = Get-ItemProperty -LiteralPath 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Explorer\User Shell Folders' -ErrorAction SilentlyContinue
    $downloads = $explorerFolders.'{374DE290-123F-4565-9164-39C4925E467B}'
    if ($downloads) {
        $downloads = [Environment]::ExpandEnvironmentVariables($downloads)
    } else {
        $downloads = Join-Path $env:USERPROFILE 'Downloads'
    }
    $source = Get-ChildItem -LiteralPath $downloads -Filter '*Five Choices Exam 1 (15 Questions)*.zip' -File |
        Where-Object { $_.Name -like 'Zang*Fu, Qi, Blood and Body Fluid.*' } |
        Sort-Object LastWriteTime -Descending |
        Select-Object -First 1
    if (-not $source) {
        throw 'No se encontro el ZIP original en Descargas. Mueve alli el ZIP descargado de Moodle y vuelve a ejecutar el comando.'
    }
} else {
    $source = Get-Item -LiteralPath $Original
}

if (-not $Destination) {
    $Destination = Join-Path $source.DirectoryName 'exam1-corregido-v2.zip'
    if (Test-Path -LiteralPath $Destination) {
        $timestamp = Get-Date -Format 'yyyyMMdd-HHmmss-fff'
        $Destination = Join-Path $source.DirectoryName "exam1-corregido-v2-$timestamp.zip"
    }
}
$Destination = [IO.Path]::GetFullPath($Destination)
if (Test-Path -LiteralPath $Destination) {
    throw 'Ya existe un archivo con ese nombre.'
}

function Read-ZipText($Archive, [string]$Name) {
    $entry = $Archive.GetEntry($Name)
    if (-not $entry) { throw "El paquete no contiene $Name." }
    $reader = New-Object System.IO.StreamReader($entry.Open())
    try { $reader.ReadToEnd() } finally { $reader.Dispose() }
}

function Write-ZipText($Archive, [string]$Name, [string]$Content) {
    $entry = $Archive.GetEntry($Name)
    if (-not $entry) { throw "El paquete no contiene $Name." }
    $entry.Delete()
    $updated = $Archive.CreateEntry($Name, [IO.Compression.CompressionLevel]::Optimal)
    $stream = $updated.Open()
    try {
        $bytes = [Text.Encoding]::UTF8.GetBytes($Content)
        $stream.Write($bytes, 0, $bytes.Length)
    } finally {
        $stream.Dispose()
    }
}

function Replace-Once([string]$Content, [string]$Old, [string]$New, [string]$Name) {
    $index = $Content.IndexOf($Old, [StringComparison]::Ordinal)
    if ($index -lt 0 -or $Content.IndexOf($Old, ($index + $Old.Length), [StringComparison]::Ordinal) -ge 0) {
        throw "El contenido de $Name no coincide con la version revisada."
    }
    $Content.Substring(0, $index) + $New + $Content.Substring($index + $Old.Length)
}

$temporary = Join-Path ([IO.Path]::GetDirectoryName($Destination)) ('.exam1-' + [Guid]::NewGuid().ToString('N') + '.tmp')
try {
    [IO.File]::Copy($source.FullName, $temporary)
    $archive = [IO.Compression.ZipFile]::Open($temporary, [IO.Compression.ZipArchiveMode]::Update)
    try {
        $manifest = Read-ZipText $archive 'imsmanifest.xml'
        if (-not $manifest.Contains('Five Choices Exam 1 (15 Questions)')) {
            throw 'El ZIP elegido no corresponde al examen solicitado.'
        }
        $quiz = Read-ZipText $archive 'QUIZDATA.json'
        $pattern = '(?s)(?<question>"QuestionText"\s*:\s*"All the following are extraordinary Fu organs except the"[^{}]*?)' +
            '(?<feedback>"Feedback"\s*:\s*\[\s*""\s*,\s*""\s*\])' +
            '(?<options>[^{}]*?"__type"\s*:\s*"MultipleChoiceQuestion"[^{}]*?"pericardium"[^{}]*?)' +
            '"RightAnswer"\s*:\s*"bones"'
        $questions = [regex]::Matches($quiz, $pattern)
        $expectedTypes = [regex]::Matches($quiz, '"__type"\s*:\s*"MultipleChoiceQuestion"').Count
        if ($expectedTypes -ne 15 -or $questions.Count -ne 1) {
            throw 'La pregunta no coincide con la version revisada. Usa el ZIP original de Moodle.'
        }
        $question = $questions[0]
        $explanation = 'The pericardium is the exception. In Chinese medicine, the extraordinary Fu organs include the brain, marrow, bones, vessels, gallbladder, and uterus.'
        $feedback = '"Feedback": ["' + $explanation + '", "' + $explanation + '"]'
        $replacement = $question.Groups['question'].Value + $feedback + $question.Groups['options'].Value +
            '"RightAnswer": "pericardium"'
        $quiz = Replace-Once $quiz $question.Value $replacement 'QUIZDATA.json'
        if ([regex]::Matches($quiz, '"__type"\s*:\s*"MultipleChoiceQuestion"').Count -ne $expectedTypes) {
            throw 'Se alteraron los tipos de pregunta al generar el paquete.'
        }

        $main = 'static/js/main.49dd8994.chunk.js'
        $mapFile = $main + '.map'
        $scriptMap = Replace-Once (Read-ZipText $archive $mapFile) 'if (Data.userResponse && Data.isAnswered && questionRef) {\r\n      const div = questionRef.current!;\r\n      div.scrollTo({ behavior: ''smooth'', top: div.clientHeight });' 'if (Data.isAnswered && questionRef.current) {\r\n      const div = questionRef.current;\r\n      div.scrollTo({ behavior: ''instant'', top: 0 });' $mapFile

        $oldScroll = 'if(u.userResponse&&u.isAnswered&&d){var e=d.current;e.scrollTo({behavior:"smooth",top:e.clientHeight})}'
        $newScroll = 'if(u.isAnswered&&d.current){d.current.scrollTo({behavior:"instant",top:0})}'
        $script = Replace-Once (Read-ZipText $archive $main) $oldScroll $newScroll.PadRight($oldScroll.Length) $main
        $style = @'
<style>
.questionHolder:has(> .Answer > .Feedback) {
    display: flex;
    flex-direction: column;
    overflow-anchor: none;
}
.questionHolder:has(> .Answer > .Feedback) > .Answer {
    display: contents;
}
.questionHolder > .Answer:has(> .Feedback) > .Feedback {
    order: -1;
    flex: none;
    padding: 54px 5% 0;
}
.questionHolder:has(> .Answer > .Feedback) > .Question {
    flex: none;
    padding-top: 20px;
    padding-bottom: 16px;
}
.questionHolder > .Answer:has(> .Feedback) > .OptionboxWrapper {
    flex: none;
    padding: 0 5% 95px;
    box-sizing: border-box;
}
@media (max-device-width: 480px), (max-width: 480px) {
    .questionHolder > .Answer:has(> .Feedback) > .Feedback {
        padding-top: 39px;
    }
    .questionHolder > .Answer:has(> .Feedback) > .OptionboxWrapper {
        padding-bottom: 67px;
    }
}
</style>
'@
        $html = Replace-Once (Read-ZipText $archive 'index.html') '</head>' ($style + "`n</head>") 'index.html'

        Write-ZipText $archive 'QUIZDATA.json' $quiz
        Write-ZipText $archive 'index.html' $html
        Write-ZipText $archive $main $script
        Write-ZipText $archive $mapFile $scriptMap
    } finally {
        $archive.Dispose()
    }
    [IO.File]::Move($temporary, $Destination)
    Write-Host "ZIP corregido listo en $Destination"
} finally {
    if (Test-Path -LiteralPath $temporary) {
        Remove-Item -LiteralPath $temporary
    }
}
