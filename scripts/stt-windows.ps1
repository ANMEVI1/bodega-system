param(
    [Parameter(Mandatory = $true)][string]$AudioPath,
    [Parameter(Mandatory = $true)][string]$VocabPath,
    [Parameter(Mandatory = $true)][string]$OutPath
)

$ErrorActionPreference = 'Stop'
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)

function Write-SttResult([string]$text, [double]$confidence, [string]$errorMsg = '') {
    $payload = @{
        text       = $text
        confidence = [Math]::Round($confidence, 3)
        error      = $errorMsg
    } | ConvertTo-Json -Compress
    [System.IO.File]::WriteAllText($OutPath, $payload, $utf8NoBom)
}

if (-not (Test-Path -LiteralPath $AudioPath)) {
    Write-SttResult '' 0 'Archivo de audio no encontrado.'
    exit 1
}

try {
    Add-Type -AssemblyName System.Speech

    $culture = [System.Globalization.CultureInfo]::GetCultureInfo('es-ES')
    $recognizers = [System.Speech.Recognition.SpeechRecognitionEngine]::InstalledRecognizers()
    $esRec = $recognizers | Where-Object { $_.Culture.Name -like 'es-*' } | Select-Object -First 1
    if ($esRec) {
        $culture = $esRec.Culture
    }

    $rec = New-Object System.Speech.Recognition.SpeechRecognitionEngine($culture)

    $dict = New-Object System.Speech.Recognition.DictationGrammar
    $dict.Weight = 0.55
    $rec.LoadGrammar($dict)

    # Load domain vocabulary + dynamic active Bodega products to maximize local Spanish recognition accuracy
    $vocabItems = @()
    if (Test-Path -LiteralPath $VocabPath) {
        $rawJson = [System.IO.File]::ReadAllText($VocabPath, $utf8NoBom)
        $parsed = $rawJson | ConvertFrom-Json
        if ($parsed -and $parsed.terms) {
            $vocabItems = @($parsed.terms | Where-Object { $_ -and $_.ToString().Trim().Length -ge 2 } | ForEach-Object { $_.ToString().Trim() })
        }
    }

    $baseTerms = @(
        'dame', 'agrega', 'ponme', 'quiero', 'lleva', 'necesito', 'vende', 'pon', 'con', 'y', 'para', 'de', 'al', 'a', 'pago',
        'un', 'una', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'doce', 'veinte',
        'medio', 'kilo', 'medio kilo', 'un cuarto', 'cuarto', 'docena', 'six pack', 'litro', 'botella', 'bolsa', 'lata', 'caja',
        'efectivo', 'yape', 'plin', 'transferencia', 'tarjeta', 'fiado',
        'si', 'sí', 'claro', 'confirmo', 'dale', 'ok', 'listo', 'perfecto', 'no', 'cancelar', 'descarta',
        'chela', 'chelas', 'birra', 'gaseosa', 'soda', 'pan', 'arroz', 'azúcar', 'aceite', 'leche'
    )

    $combinedTerms = @($baseTerms + $vocabItems | ForEach-Object { $_.ToLowerInvariant().Trim() } | Where-Object { $_.Length -ge 2 } | Select-Object -Unique)

    if ($combinedTerms.Count -gt 0) {
        $choices = New-Object System.Speech.Recognition.Choices([string[]]$combinedTerms)
        $phrase = New-Object System.Speech.Recognition.GrammarBuilder
        $phrase.Culture = $culture
        $phrase.Append($choices, 1, 14)

        $domGrammar = New-Object System.Speech.Recognition.Grammar($phrase)
        $domGrammar.Weight = 0.85
        $rec.LoadGrammar($domGrammar)
    }

    $rec.SetInputToWaveFile($AudioPath)

    $segments = @()
    $confSum = 0.0
    $count = 0

    while ($null -ne ($result = $rec.Recognize())) {
        if ($result.Text -and $result.Text.Trim() -ne '') {
            $segments += $result.Text.Trim()
            $confSum += [double]$result.Confidence
            $count++
        }
    }

    $rec.SetInputToNull()
    $rec.Dispose()

    $finalText = ($segments -join ' ').Trim()
    $avgConf = if ($count -gt 0) { $confSum / $count } else { 0.0 }

    Write-SttResult $finalText $avgConf ''
}
catch {
    Write-SttResult '' 0 $_.Exception.Message
    exit 1
}
