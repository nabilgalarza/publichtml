<?php
/**
 * Extracción robusta de JSON desde respuestas de modelos (Gemini Pro / OpenAI / Qwen).
 */

/**
 * Concatena solo partes de texto útiles de una respuesta Gemini (omite thought).
 *
 * @param array $apiJson decode de generateContent
 */
function improgyp_calc_gemini_collect_text(array $apiJson): string
{
    $rawText = '';
    $parts = $apiJson['candidates'][0]['content']['parts'] ?? [];
    if (!is_array($parts)) {
        return '';
    }
    foreach ($parts as $part) {
        if (!is_array($part)) {
            continue;
        }
        // Gemini 2.5+/3.x: parts de pensamiento
        if (!empty($part['thought']) || isset($part['thoughtSignature'])) {
            continue;
        }
        if (!empty($part['text']) && is_string($part['text'])) {
            $rawText .= $part['text'];
        }
    }
    // Fallback: si todo era thought, intentar cualquier text
    if (trim($rawText) === '') {
        foreach ($parts as $part) {
            if (is_array($part) && !empty($part['text']) && is_string($part['text'])) {
                $rawText .= $part['text'];
            }
        }
    }
    return trim($rawText);
}

/**
 * Quita fences markdown y prosa; devuelve el primer objeto JSON parseable.
 *
 * @return array|null
 */
function improgyp_calc_extract_json_object(string $raw): ?array
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }

    // Fence ```json ... ```
    if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $raw, $m)) {
        $raw = trim($m[1]);
    }

    $direct = json_decode($raw, true);
    if (is_array($direct)) {
        return $direct;
    }

    // Varios candidatos: objetos {…} con llaves balanceadas (respeta strings)
    $candidates = improgyp_calc_json_brace_slices($raw);
    // Preferir el más largo (suele ser el payload completo)
    usort($candidates, static function ($a, $b) {
        return strlen($b) <=> strlen($a);
    });
    foreach ($candidates as $slice) {
        $parsed = json_decode($slice, true);
        if (is_array($parsed)) {
            return $parsed;
        }
        // Trailing commas comunes
        $fixed = preg_replace('/,\s*([}\]])/', '$1', $slice);
        if (is_string($fixed)) {
            $parsed = json_decode($fixed, true);
            if (is_array($parsed)) {
                return $parsed;
            }
        }
    }

    return null;
}

/**
 * @return list<string>
 */
function improgyp_calc_json_brace_slices(string $raw): array
{
    $out = [];
    $len = strlen($raw);
    for ($i = 0; $i < $len; $i++) {
        if ($raw[$i] !== '{') {
            continue;
        }
        $depth = 0;
        $inStr = false;
        $esc = false;
        for ($j = $i; $j < $len; $j++) {
            $c = $raw[$j];
            if ($inStr) {
                if ($esc) {
                    $esc = false;
                } elseif ($c === '\\') {
                    $esc = true;
                } elseif ($c === '"') {
                    $inStr = false;
                }
                continue;
            }
            if ($c === '"') {
                $inStr = true;
                continue;
            }
            if ($c === '{') {
                $depth++;
            } elseif ($c === '}') {
                $depth--;
                if ($depth === 0) {
                    $out[] = substr($raw, $i, $j - $i + 1);
                    $i = $j;
                    break;
                }
            }
        }
    }
    return $out;
}
