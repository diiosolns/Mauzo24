<?php

/**
 * Wrap user-facing messages in PHP with __() (Phase 8 localisation tool).
 *
 *   php scripts/i18n/wrap-php-messages.php [--write] app/Http app/Services …
 *
 * Handles:  ->with('success'|'error'|'warning'|'info'|'status', MSG)
 *           new (\)?RuntimeException(MSG) / InvalidArgumentException / DomainException
 *           ->withErrors(['field' => MSG]) / ValidationException::withMessages(['field' => MSG])
 * MSG may be a string literal or a concatenation of literals and expressions:
 *   'Paid '.$x.' of '.$y  →  __('Paid :v1 of :v2', ['v1' => $x, 'v2' => $y])
 * Anything else (ternaries at the top level, sprintf, already wrapped) is left alone.
 * Prints the message keys (JSON) on stdout.
 */
$write = in_array('--write', $argv, true);
$paths = array_values(array_filter(array_slice($argv, 1), fn ($a) => $a !== '--write'));
$files = [];
foreach ($paths as $p) {
    if (is_file($p)) {
        $files[] = $p;

        continue;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p)) as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
            $files[] = $f->getPathname();
        }
    }
}

$keys = [];
$changed = 0;

function tokText($t): string
{
    return is_array($t) ? $t[1] : $t;
}

function tokId($t)
{
    return is_array($t) ? $t[0] : $t;
}

/** Index of the token after the expression starting at $i (stops at ',' or ')' or ']' at depth 0). */
function exprEnd(array $toks, int $i): int
{
    $depth = 0;
    for ($n = count($toks); $i < $n; $i++) {
        $t = tokText($toks[$i]);
        if (in_array($t, ['(', '[', '{'], true) || (is_array($toks[$i]) && in_array($toks[$i][0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
            $depth++;
        } elseif (in_array($t, [')', ']', '}'], true)) {
            if ($depth === 0) {
                return $i;
            }
            $depth--;
        } elseif ($t === ',' && $depth === 0) {
            return $i;
        }
    }

    return $i;
}

function phpString(string $lit): ?string
{
    if ($lit[0] === "'") {
        return str_replace(["\\'", '\\\\'], ["'", '\\'], substr($lit, 1, -1));
    }
    if ($lit[0] === '"' && ! preg_match('/(?<!\\\\)\$/', $lit)) {
        return stripcslashes(substr($lit, 1, -1));
    }

    return null;
}

/** Convert tokens [$a, $b) into __() form, or null when not a plain message. */
function convert(array $toks, int $a, int $b, array &$keys): ?string
{
    // trim whitespace
    while ($a < $b && tokId($toks[$a]) === T_WHITESPACE) {
        $a++;
    }
    while ($b > $a && tokId($toks[$b - 1]) === T_WHITESPACE) {
        $b--;
    }
    if ($a >= $b) {
        return null;
    }
    $first = $toks[$a];
    if (is_array($first) && $first[0] === T_STRING && in_array($first[1], ['__', 'trans', 'trans_choice'], true)) {
        return null;   // already translated
    }
    // split by top-level '.'
    $parts = [];
    $cur = [];
    $depth = 0;
    for ($i = $a; $i < $b; $i++) {
        $t = tokText($toks[$i]);
        if (in_array($t, ['(', '[', '{'], true)) {
            $depth++;
        } elseif (in_array($t, [')', ']', '}'], true)) {
            $depth--;
        }
        if ($depth === 0 && $t === '.') {
            $parts[] = $cur;
            $cur = [];

            continue;
        }
        if ($depth === 0 && in_array($t, ['?', '??', ':'], true) || ($depth === 0 && is_array($toks[$i]) && in_array($toks[$i][0], [T_COALESCE, T_BOOLEAN_AND, T_BOOLEAN_OR], true))) {
            return null;   // top-level ternary / boolean: too ambiguous
        }
        $cur[] = $toks[$i];
    }
    $parts[] = $cur;
    $template = '';
    $repl = [];
    $hasLiteral = false;
    foreach ($parts as $p) {
        $p = array_values(array_filter($p, fn ($t) => tokId($t) !== T_WHITESPACE));
        if (count($p) === 1 && tokId($p[0]) === T_CONSTANT_ENCAPSED_STRING) {
            $s = phpString($p[0][1]);
            if ($s === null) {
                return null;
            }
            $template .= $s;
            $hasLiteral = true;

            continue;
        }
        // "…{$expr}…" interpolated string: literal pieces + placeholders
        if (count($p) >= 2 && tokText($p[0]) === '"' && tokText($p[count($p) - 1]) === '"') {
            $inner = array_slice($p, 1, -1);
            for ($j = 0, $m = count($inner); $j < $m; $j++) {
                $it = $inner[$j];
                if (tokId($it) === T_ENCAPSED_AND_WHITESPACE) {
                    $template .= stripcslashes($it[1]);
                    $hasLiteral = true;
                } elseif (tokId($it) === T_CURLY_OPEN) {
                    $code = '';
                    $d = 1;
                    for ($j++; $j < $m; $j++) {
                        $tt = tokText($inner[$j]);
                        if ($tt === '{' || tokId($inner[$j]) === T_CURLY_OPEN) {
                            $d++;
                        } elseif ($tt === '}' && --$d === 0) {
                            break;
                        }
                        $code .= $tt;
                    }
                    $name = 'v'.(count($repl) + 1);
                    $repl[$name] = $code;
                    $template .= ':'.$name;
                } elseif (tokId($it) === T_VARIABLE) {
                    $code = $it[1];
                    while ($j + 1 < $m && tokId($inner[$j + 1]) === T_OBJECT_OPERATOR && tokId($inner[$j + 2] ?? null) === T_STRING) {
                        $code .= '->'.$inner[$j + 2][1];
                        $j += 2;
                    }
                    $name = 'v'.(count($repl) + 1);
                    $repl[$name] = $code;
                    $template .= ':'.$name;
                } else {
                    return null;   // unsupported interpolation
                }
            }

            continue;
        }
        $code = trim(implode('', array_map('tokText', $p)));
        if ($code === '') {
            return null;
        }
        $name = 'v'.(count($repl) + 1);
        $repl[$name] = $code;
        $template .= ':'.$name;
    }
    if (! $hasLiteral || ! preg_match('/[A-Za-z]{2}/', $template)) {
        return null;
    }
    $keys[$template] = true;
    $q = "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $template)."'";
    if (! $repl) {
        return '__('.$q.')';
    }

    return '__('.$q.', ['.implode(', ', array_map(fn ($k, $v) => "'$k' => $v", array_keys($repl), $repl)).'])';
}

foreach ($files as $file) {
    $src = file_get_contents($file);
    $toks = token_get_all($src);
    $edits = [];   // [startTok, endTok, replacement]
    $n = count($toks);
    for ($i = 0; $i < $n; $i++) {
        $t = $toks[$i];
        // ->with('success', MSG)
        if (is_array($t) && $t[0] === T_OBJECT_OPERATOR && isset($toks[$i + 1]) && tokText($toks[$i + 1]) === 'with' && tokText($toks[$i + 2] ?? '') === '(') {
            $k = $i + 3;
            while (tokId($toks[$k]) === T_WHITESPACE) {
                $k++;
            }
            if (tokId($toks[$k]) === T_CONSTANT_ENCAPSED_STRING && in_array(trim($toks[$k][1], "'\""), ['success', 'error', 'warning', 'info', 'status'], true)) {
                $k++;
                while (tokId($toks[$k]) === T_WHITESPACE) {
                    $k++;
                }
                if (tokText($toks[$k]) === ',') {
                    $s = $k + 1;
                    $e = exprEnd($toks, $s);
                    if (($r = convert($toks, $s, $e, $keys)) !== null) {
                        $edits[] = [$s, $e, ' '.$r];
                    }
                }
            }
        }
        // $this->attempt($fn, MSG|fn ($x) => MSG, …): the success message (2nd argument)
        if (is_array($t) && $t[0] === T_OBJECT_OPERATOR && tokText($toks[$i + 1] ?? '') === 'attempt' && tokText($toks[$i + 2] ?? '') === '(') {
            $e1 = exprEnd($toks, $i + 3);
            if (tokText($toks[$e1] ?? '') === ',') {
                $s = $e1 + 1;
                $e = exprEnd($toks, $s);
                $k = $s;
                while (tokId($toks[$k]) === T_WHITESPACE) {
                    $k++;
                }
                if (is_array($toks[$k]) && $toks[$k][0] === T_FN) {
                    for ($m = $k; $m < $e && tokId($toks[$m]) !== T_DOUBLE_ARROW; $m++);
                    if ($m < $e && ($r = convert($toks, $m + 1, $e, $keys)) !== null) {
                        $edits[] = [$m + 1, $e, ' '.$r];
                    }
                } elseif (($r = convert($toks, $s, $e, $keys)) !== null) {
                    $edits[] = [$s, $e, ' '.$r];
                }
            }
        }
        // new RuntimeException(MSG)
        if (is_array($t) && $t[0] === T_NEW) {
            $k = $i + 1;
            while (tokId($toks[$k]) === T_WHITESPACE) {
                $k++;
            }
            $name = tokText($toks[$k]);
            if (preg_match('/\\\\?(RuntimeException|InvalidArgumentException|DomainException|InsufficientStock|InsufficientBalance)$/', $name) && tokText($toks[$k + 1] ?? '') === '(') {
                $s = $k + 2;
                $e = exprEnd($toks, $s);
                if (($r = convert($toks, $s, $e, $keys)) !== null) {
                    $edits[] = [$s, $e, $r];
                }
            }
        }
        // withErrors([...]) / withMessages([...]): values of the array literal
        if (is_array($t) && $t[0] === T_STRING && in_array($t[1], ['withErrors', 'withMessages'], true) && tokText($toks[$i + 1] ?? '') === '(' && tokText($toks[$i + 2] ?? '') === '[') {
            $k = $i + 3;
            while ($k < $n && tokText($toks[$k]) !== ']') {
                if (tokId($toks[$k]) === T_DOUBLE_ARROW) {
                    $s = $k + 1;
                    $e = exprEnd($toks, $s);
                    if (($r = convert($toks, $s, $e, $keys)) !== null) {
                        $edits[] = [$s, $e, ' '.$r];
                    }
                    $k = $e;

                    continue;
                }
                $k++;
            }
        }
    }
    if (! $edits) {
        continue;
    }
    usort($edits, fn ($x, $y) => $y[0] <=> $x[0]);
    $out = array_map('tokText', $toks);
    foreach ($edits as [$s, $e, $r]) {
        array_splice($out, $s, $e - $s, [$r]);
    }
    $new = implode('', $out);
    if ($new !== $src) {
        $changed++;
        if ($write) {
            file_put_contents($file, $new);
        }
    }
}
fwrite(STDERR, "files changed: $changed, keys: ".count($keys)."\n");
echo json_encode(array_keys($keys), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
