<?php

declare(strict_types=1);

namespace Ecosystem;

/**
 * Reads the calls in one PHP file and follows their arguments back through
 * the file's own helper methods, so a topic or a capability a caller passes
 * to a helper is checked where the caller names it.
 *
 * One file at a time: a helper called from another class is not followed.
 * Whatever it cannot name comes back as unknown, never as a guess, so a check
 * built on it can tell "missing" from "could not see".
 *
 * A value is ['kind' => 'strings', 'lits' => [...]] for a name, or
 * ['kind' => 'keys', 'keys' => [...]] for the keys of an array, each with
 * 'params' (positions of the enclosing method's parameters it still depends
 * on) and 'unknown'.
 */
final class Calls
{
    private const DEPTH = 6;

    /** @var array<int, array{0: int|string, 1: string, 2: int}> tokens without whitespace and comments */
    private array $t = [];
    private int $n = 0;
    private string $class = '';
    /** @var array<string, string> class constant => string value */
    private array $consts = [];
    /** @var array<string, array{name: string, params: string[], start: int, end: int}> by lower-case name */
    private array $functions = [];
    /** @var array<int, array{0: int, 1: int}> closure and arrow function bodies */
    private array $closures = [];
    /** @var array<string, string> imported short name => fully qualified class */
    private array $imports = [];

    /**
     * @param array<string, string> $sharedConsts string constants the rest of
     *        the plugin defines once, for a name a parent class holds
     */
    public function __construct(string $code, private array $sharedConsts = [])
    {
        $line = 1;
        foreach (token_get_all($code) as $token) {
            if (is_array($token)) {
                $line = $token[2];
                if (!in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG, T_CLOSE_TAG, T_INLINE_HTML], true)) {
                    $this->t[] = [$token[0], $token[1], $line];
                }
                $line += substr_count($token[1], "\n");
            } else {
                $this->t[] = [$token, $token, $line];
            }
        }
        $this->n = count($this->t);
        $this->index();
    }

    /** @return array<string, string> the file's string constants */
    public function constants(): array
    {
        return $this->consts;
    }

    /**
     * Calls to a static method of a class, as `\Foo\Bar::method(`, or by the
     * class's imported short name.
     *
     * @return array<int, array{at: int, line: int, fn: ?string, args: array<int|string, array{0: int, 1: int}>}>
     */
    public function staticCalls(string $class, string $method): array
    {
        $class = ltrim($class, '\\');
        $names = [$class];
        foreach ($this->imports as $short => $full) {
            if ($full === $class) {
                $names[] = $short;
            }
        }
        $out = [];
        for ($i = 0; $i + 3 < $this->n; $i++) {
            if (in_array($this->t[$i][0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)
                && in_array(ltrim($this->t[$i][1], '\\'), $names, true)
                && $this->t[$i + 1][0] === T_DOUBLE_COLON
                && strcasecmp($this->t[$i + 2][1], $method) === 0
                && $this->t[$i + 3][0] === '(') {
                $out[] = $this->callAt($i, $i + 3);
            }
        }

        return $out;
    }

    /**
     * Calls to an instance method by name, as `->method(`, on any object.
     *
     * @param string[] $methods
     * @return array<int, array{at: int, line: int, fn: ?string, method: string, args: array<int|string, array{0: int, 1: int}>}>
     */
    public function methodCalls(array $methods): array
    {
        $out = [];
        for ($i = 0; $i + 2 < $this->n; $i++) {
            if (in_array($this->t[$i][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)
                && $this->t[$i + 2][0] === '(') {
                foreach ($methods as $method) {
                    if (strcasecmp($this->t[$i + 1][1], $method) === 0) {
                        $out[] = $this->callAt($i, $i + 2) + ['method' => $method];
                    }
                }
            }
        }

        return $out;
    }

    /**
     * Every place a call's arguments are named: the call itself when they are
     * literals there, else each call of the helper it sits in, followed up as
     * far as the file goes.
     *
     * @param array<int, array{0: 'strings'|'keys', 1: int, 2: string}> $wanted kind, position, parameter name
     * @return array<int, array{line: int, values: array<int, array>}>
     */
    public function resolve(array $call, array $wanted): array
    {
        $values = [];
        foreach ($wanted as [$kind, $position, $name]) {
            $slice = $call['args'][$position] ?? $call['args'][$name] ?? null;
            $values[] = $slice === null ? self::unknown($kind) : $this->evaluate($kind, $slice, $call['fn']);
        }

        return $this->up($call['fn'], $values, $call['line'], 0);
    }

    /** @return array<int, array{line: int, values: array<int, array>}> */
    private function up(?string $fn, array $values, int $line, int $depth): array
    {
        $open = array_filter($values, fn ($v) => $v['params'] !== []);
        $sites = $open && $fn !== null && $depth < self::DEPTH ? $this->ownCalls($fn) : [];
        if (!$open) {
            return [['line' => $line, 'values' => $values]];
        }
        if (!$sites) {
            // The helper is called from another file, or not at all.
            return [['line' => $line, 'values' => array_map(fn ($v) => $v['params'] ? ['params' => [], 'unknown' => true] + $v : $v, $values)]];
        }
        $params = $this->functions[strtolower($fn)]['params'];
        $out = [];
        foreach ($sites as $site) {
            $next = [];
            foreach ($values as $value) {
                $resolved = ['params' => []] + $value;
                foreach ($value['params'] as $i) {
                    $arg = $site['args'][$i] ?? $site['args'][ltrim($params[$i] ?? '', '$')] ?? null;
                    $resolved = self::merge($resolved, $arg === null ? self::unknown($value['kind']) : $this->evaluate($value['kind'], $arg, $site['fn']));
                }
                $next[] = $resolved;
            }
            array_push($out, ...$this->up($site['fn'], $next, $site['line'], $depth + 1));
        }

        return $out;
    }

    private function evaluate(string $kind, array $slice, ?string $fn): array
    {
        return $kind === 'keys' ? $this->keys($slice, $fn, 0, []) : $this->strings($slice, $fn, 0, []);
    }

    /**
     * A name: a literal, a class constant, a parameter, a local set to one of
     * those, every arm of a match or ternary, or what a helper returns.
     */
    private function strings(array $slice, ?string $fn, int $depth, array $visiting): array
    {
        [$from, $to] = $this->trim($slice);
        $value = ['kind' => 'strings', 'lits' => [], 'params' => [], 'unknown' => false];
        if ($from >= $to || $depth >= self::DEPTH) {
            return ['unknown' => true] + $value;
        }
        $first = $this->t[$from];
        if ($to - $from === 1 && $first[0] === T_CONSTANT_ENCAPSED_STRING) {
            $value['lits'][] = self::unquote($first[1]);

            return $value;
        }
        if (($to - $from === 1 && $first[0] === T_STRING && strtolower($first[1]) === 'null') || $first[0] === T_THROW) {
            // Nothing goes out under it.
            return $value;
        }
        if ($to - $from === 3 && $this->t[$from + 1][0] === T_DOUBLE_COLON && $this->isOwnClass($first)) {
            $const = $this->t[$from + 2][1];
            if (isset($this->consts[$const]) || isset($this->sharedConsts[$const])) {
                $value['lits'][] = $this->consts[$const] ?? $this->sharedConsts[$const];

                return $value;
            }
        }
        if ($to - $from === 1 && $first[0] === T_VARIABLE) {
            return $this->variable($value, $first[1], $fn, $depth, $visiting);
        }
        if ($first[0] === T_MATCH && ($this->t[$from + 1][0] ?? null) === '(') {
            $open = $this->close($from + 1) + 1;
            if (($this->t[$open][0] ?? null) === '{' && $this->close($open) === $to - 1) {
                foreach ($this->split([$open + 1, $to - 1], ',') as $arm) {
                    $arrow = $arm[0] < $arm[1] ? $this->find($arm, T_DOUBLE_ARROW) : null;
                    if ($arrow !== null) {
                        $value = self::merge($value, $this->strings([$arrow + 1, $arm[1]], $fn, $depth + 1, $visiting));
                    }
                }

                return $value;
            }
        }
        $question = $this->find([$from, $to], '?');
        if ($question !== null) {
            $colon = $this->find([$question + 1, $to], ':');
            if ($colon === null || $colon === $question + 1) {
                return ['unknown' => true] + $value;
            }
            $value = self::merge($value, $this->strings([$question + 1, $colon], $fn, $depth + 1, $visiting));

            return self::merge($value, $this->strings([$colon + 1, $to], $fn, $depth + 1, $visiting));
        }
        $coalesce = $this->find([$from, $to], T_COALESCE);
        if ($coalesce !== null) {
            $value = self::merge($value, $this->strings([$from, $coalesce], $fn, $depth + 1, $visiting));

            return self::merge($value, $this->strings([$coalesce + 1, $to], $fn, $depth + 1, $visiting));
        }
        $name = $this->ownCallAt($from);
        if ($name !== null && $this->close($name[1]) === $to - 1) {
            return $this->returned('strings', $name[0], $this->args($name[1]), $fn, $depth, $visiting);
        }

        return ['unknown' => true] + $value;
    }

    /** The keys of an array: a literal, a union, a merge, a parameter, a local, or what a helper returns. */
    private function keys(array $slice, ?string $fn, int $depth, array $visiting): array
    {
        [$from, $to] = $this->trim($slice);
        $value = ['kind' => 'keys', 'keys' => [], 'params' => [], 'unknown' => false];
        if ($from >= $to || $depth >= self::DEPTH) {
            return ['unknown' => true] + $value;
        }

        $parts = $this->split([$from, $to], '+');
        if (count($parts) > 1) {
            foreach ($parts as $part) {
                $value = self::merge($value, $this->keys($part, $fn, $depth + 1, $visiting));
            }

            return $value;
        }

        $first = $this->t[$from];
        if ($first[0] === '[' && $this->close($from) === $to - 1) {
            return $this->literal([$from + 1, $to - 1], $fn, $depth, $visiting);
        }
        if ($first[0] === T_ARRAY && ($this->t[$from + 1][0] ?? null) === '(' && $this->close($from + 1) === $to - 1) {
            return $this->literal([$from + 2, $to - 1], $fn, $depth, $visiting);
        }
        if (in_array($first[0], [T_STRING, T_NAME_FULLY_QUALIFIED], true) && ($this->t[$from + 1][0] ?? null) === '(' && $this->close($from + 1) === $to - 1) {
            $function = strtolower(ltrim($first[1], '\\'));
            $args = $this->args($from + 1);
            if (in_array($function, ['array_merge', 'array_replace', 'array_merge_recursive', 'array_replace_recursive'], true)) {
                foreach ($args as $arg) {
                    $value = self::merge($value, $this->keys($arg, $fn, $depth + 1, $visiting));
                }

                return $value;
            }
            if ($function === 'compact') {
                foreach ($args as $arg) {
                    $name = $this->strings($arg, $fn, $depth + 1, $visiting);
                    $value['keys'] = array_merge($value['keys'], $name['lits']);
                    $value['unknown'] = $value['unknown'] || $name['unknown'] || $name['params'];
                }

                return $value;
            }
        }
        if ($to - $from === 1 && $first[0] === T_VARIABLE) {
            return $this->variable($value, $first[1], $fn, $depth, $visiting);
        }

        // self::helper(...), static::helper(...), $this->helper(...): what it returns.
        $name = $this->ownCallAt($from);
        if ($name !== null && $this->close($name[1]) === $to - 1) {
            return $this->returned('keys', $name[0], $this->args($name[1]), $fn, $depth, $visiting);
        }

        return ['unknown' => true] + $value;
    }

    /** What a helper returns, its parameters filled from the call's arguments. */
    private function returned(string $kind, string $helper, array $args, ?string $fn, int $depth, array $visiting): array
    {
        $eval = fn (array $slice, ?string $in) => $kind === 'keys'
            ? $this->keys($slice, $in, $depth + 1, $visiting)
            : $this->strings($slice, $in, $depth + 1, $visiting);
        $value = self::unknown($kind);
        $value['unknown'] = false;
        $def = $this->functions[strtolower($helper)];
        $returns = 0;
        for ($i = $def['start'] + 1; $i < $def['end']; $i++) {
            if ($this->t[$i][0] !== T_RETURN || $this->inClosure($i, $def)) {
                continue;
            }
            $returns++;
            $got = $eval([$i + 1, $this->statementEnd($i + 1)], $def['name']);
            foreach ($got['params'] as $p) {
                $arg = $args[$p] ?? null;
                $got = self::merge($got, $arg === null ? self::unknown($kind) : $eval($arg, $fn));
            }
            $value = self::merge($value, ['params' => []] + $got);
        }

        return $returns ? $value : ['unknown' => true] + $value;
    }

    /** @param array{0: int, 1: int} $inner the tokens between the brackets */
    private function literal(array $inner, ?string $fn, int $depth, array $visiting): array
    {
        $value = ['kind' => 'keys', 'keys' => [], 'params' => [], 'unknown' => false];
        foreach ($this->split($inner, ',') as [$from, $to]) {
            if ($from >= $to) {
                continue;
            }
            if ($this->t[$from][0] === T_ELLIPSIS) {
                $value = self::merge($value, $this->keys([$from + 1, $to], $fn, $depth + 1, $visiting));
                continue;
            }
            $arrow = $this->find([$from, $to], T_DOUBLE_ARROW);
            if ($arrow === null) {
                continue;
            }
            $key = $this->strings([$from, $arrow], $fn, $depth + 1, $visiting);
            $value['keys'] = array_merge($value['keys'], $key['lits']);
            if ($key['unknown'] || $key['params']) {
                $value['unknown'] = true;
            }
        }

        return $value;
    }

    /** A variable: the enclosing method's parameter, or whatever the method assigns to it. */
    private function variable(array $value, string $var, ?string $fn, int $depth, array $visiting): array
    {
        $def = $fn !== null ? ($this->functions[strtolower($fn)] ?? null) : null;
        if ($def === null) {
            return ['unknown' => true] + $value;
        }
        $position = array_search($var, $def['params'], true);
        if ($position !== false) {
            $value['params'][] = $position;

            return $value;
        }
        if (in_array($var, $visiting, true)) {
            // $payload = $payload + [...]: its keys come from the other assignments.
            return $value;
        }
        $visiting[] = $var;
        $assigned = false;
        $eval = fn (array $slice) => $value['kind'] === 'keys'
            ? $this->keys($slice, $fn, $depth + 1, $visiting)
            : $this->strings($slice, $fn, $depth + 1, $visiting);
        for ($i = $def['start'] + 1; $i < $def['end']; $i++) {
            if ($this->t[$i][0] !== T_VARIABLE || $this->t[$i][1] !== $var) {
                continue;
            }
            $next = $this->t[$i + 1][0] ?? null;
            if ($next === '=' || ($next === T_PLUS_EQUAL && $value['kind'] === 'keys')) {
                $assigned = true;
                $value = self::merge($value, $eval([$i + 2, $this->statementEnd($i + 2)]));
            } elseif ($next === '[' && $value['kind'] === 'keys') {
                // $payload['field'] = ...
                $close = $this->close($i + 1);
                if (($this->t[$close + 1][0] ?? null) !== '=' && ($this->t[$close + 1][0] ?? null) !== '[') {
                    continue;
                }
                $assigned = true;
                if ($close === $i + 2) {
                    continue; // $payload[] = ...
                }
                $key = $this->strings([$i + 2, $close], $fn, $depth + 1, $visiting);
                $value['keys'] = array_merge($value['keys'], $key['lits']);
                if ($key['unknown'] || $key['params']) {
                    $value['unknown'] = true;
                }
            } elseif (($this->t[$i - 1][0] ?? null) === T_AS || in_array($next, [T_COALESCE_EQUAL, T_CONCAT_EQUAL, T_PLUS_EQUAL], true)) {
                // Set by a foreach, or added to in a way the check does not follow.
                $assigned = true;
                $value['unknown'] = true;
            }
        }

        return $assigned ? $value : ['unknown' => true] + $value;
    }

    private static function merge(array $a, array $b): array
    {
        $field = $a['kind'] === 'keys' ? 'keys' : 'lits';
        $a[$field] = array_values(array_unique(array_merge($a[$field], $b[$field] ?? [])));
        $a['params'] = array_values(array_unique(array_merge($a['params'], $b['params'])));
        $a['unknown'] = $a['unknown'] || $b['unknown'];

        return $a;
    }

    private static function unknown(string $kind): array
    {
        return $kind === 'keys'
            ? ['kind' => 'keys', 'keys' => [], 'params' => [], 'unknown' => true]
            : ['kind' => 'strings', 'lits' => [], 'params' => [], 'unknown' => true];
    }

    // ---------------------------------------------------------------- tokens

    private function index(): void
    {
        for ($i = 0; $i < $this->n; $i++) {
            $type = $this->t[$i][0];
            $prev = $this->t[$i - 1][0] ?? null;
            if ($type === T_USE && $this->class === '' && !$this->insideFunction($i)) {
                $this->import($i);
            } elseif ($type === T_CLASS && $this->class === '' && $prev !== T_DOUBLE_COLON && $prev !== T_NEW
                && ($this->t[$i + 1][0] ?? null) === T_STRING) {
                $this->class = $this->t[$i + 1][1];
            } elseif ($type === T_CONST) {
                $this->readConstants($i);
            } elseif ($type === T_FUNCTION || $type === T_FN) {
                $this->function($i);
            }
        }
    }

    private function import(int $i): void
    {
        $end = $this->statementEnd($i + 1);
        foreach ($this->split([$i + 1, $end], ',') as [$from, $to]) {
            if ($from < $to && in_array($this->t[$from][0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_STRING], true)) {
                $full = ltrim($this->t[$from][1], '\\');
                $alias = ($this->t[$to - 2][0] ?? null) === T_AS ? $this->t[$to - 1][1] : substr($full, (int) strrpos('\\' . $full, '\\'));
                $this->imports[$alias] = $full;
            }
        }
    }

    private function readConstants(int $i): void
    {
        $end = $this->statementEnd($i + 1);
        foreach ($this->split([$i + 1, $end], ',') as [$from, $to]) {
            $eq = $this->find([$from, $to], '=');
            if ($eq !== null && $eq > $from && $eq + 2 === $to && $this->t[$eq + 1][0] === T_CONSTANT_ENCAPSED_STRING) {
                $this->consts[$this->t[$eq - 1][1]] = self::unquote($this->t[$eq + 1][1]);
            }
        }
    }

    private function function(int $i): void
    {
        $j = $i + 1;
        if (($this->t[$j][0] ?? null) === '&') {
            $j++;
        }
        $named = $this->t[$i][0] === T_FUNCTION && ($this->t[$j][0] ?? null) !== '('
            && preg_match('/^[A-Za-z_]\w*$/', $this->t[$j][1] ?? '') === 1;
        $open = $named ? $j + 1 : $j;
        if (($this->t[$open][0] ?? null) !== '(') {
            return;
        }
        $close = $this->close($open);
        $params = [];
        $depth = 0;
        for ($k = $open + 1; $k < $close; $k++) {
            $depth += $this->opens($this->t[$k][0]) ? 1 : (in_array($this->t[$k][0], [')', ']', '}'], true) ? -1 : 0);
            if ($depth === 0 && $this->t[$k][0] === T_VARIABLE) {
                $params[] = $this->t[$k][1];
            }
        }
        if ($this->t[$i][0] === T_FN) {
            $this->closures[] = [$close, $this->statementEnd($close + 1)];

            return;
        }
        for ($k = $close + 1; $k < $this->n; $k++) {
            if ($this->t[$k][0] === ';') {
                return;
            }
            if ($this->t[$k][0] === '{') {
                break;
            }
        }
        if ($k >= $this->n) {
            return;
        }
        $end = $this->close($k);
        if (!$named) {
            $this->closures[] = [$k, $end];
        } elseif (!isset($this->functions[strtolower($this->t[$j][1])])) {
            $this->functions[strtolower($this->t[$j][1])] = ['name' => $this->t[$j][1], 'params' => $params, 'start' => $k, 'end' => $end];
        }
    }

    /** @return array{at: int, line: int, fn: ?string, args: array<int|string, array{0: int, 1: int}>} */
    private function callAt(int $at, int $open): array
    {
        return ['at' => $at, 'line' => $this->t[$at][2], 'fn' => $this->functionAt($at), 'args' => $this->args($open)];
    }

    /** Calls of one of the file's own methods: self::m(, static::m(, Class::m(, $this->m(. */
    private function ownCalls(string $fn): array
    {
        $out = [];
        for ($i = 0; $i < $this->n; $i++) {
            $hit = $this->ownCallAt($i);
            if ($hit !== null && strcasecmp($hit[0], $fn) === 0) {
                $out[] = $this->callAt($i, $hit[1]);
            }
        }

        return $out;
    }

    /** @return array{0: string, 1: int}|null method name and the index of its opening bracket */
    private function ownCallAt(int $i): ?array
    {
        $a = $this->t[$i] ?? null;
        $b = $this->t[$i + 1] ?? null;
        $c = $this->t[$i + 2] ?? null;
        $d = $this->t[$i + 3] ?? null;
        if ($a === null || $b === null || $c === null || $d === null || $d[0] !== '(' || !isset($this->functions[strtolower($c[1])])) {
            return null;
        }
        $static = $b[0] === T_DOUBLE_COLON && $this->isOwnClass($a);
        $instance = in_array($b[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true) && $a[0] === T_VARIABLE && $a[1] === '$this';

        return $static || $instance ? [$c[1], $i + 3] : null;
    }

    private function isOwnClass(array $token): bool
    {
        if ($token[0] === T_STATIC) {
            return true;
        }

        return in_array($token[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)
            && (strcasecmp($token[1], 'self') === 0 || ($this->class !== '' && substr($token[1], (int) strrpos('\\' . $token[1], '\\')) === $this->class));
    }

    private function functionAt(int $i): ?string
    {
        foreach ($this->functions as $def) {
            if ($i > $def['start'] && $i < $def['end']) {
                return $def['name'];
            }
        }

        return null;
    }

    private function insideFunction(int $i): bool
    {
        return $this->functionAt($i) !== null;
    }

    private function inClosure(int $i, array $def): bool
    {
        foreach ($this->closures as [$start, $end]) {
            if ($start > $def['start'] && $end < $def['end'] && $i > $start && $i < $end) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int|string, array{0: int, 1: int}> positional and named arguments */
    private function args(int $open): array
    {
        $out = [];
        $position = 0;
        foreach ($this->split([$open + 1, $this->close($open)], ',') as [$from, $to]) {
            if ($from >= $to) {
                continue;
            }
            if (($this->t[$from + 1][0] ?? null) === ':' && preg_match('/^[A-Za-z_]\w*$/', $this->t[$from][1]) === 1) {
                $out[$this->t[$from][1]] = [$from + 2, $to];
            } else {
                $out[$position++] = [$from, $to];
            }
        }

        return $out;
    }

    /** @return array{0: int, 1: int} the slice without enclosing brackets or a string cast */
    private function trim(array $slice): array
    {
        [$from, $to] = $slice;
        while ($from < $to) {
            if ($this->t[$from][0] === T_STRING_CAST) {
                $from++;
            } elseif ($this->t[$from][0] === '(' && $this->close($from) === $to - 1) {
                $from++;
                $to--;
            } else {
                break;
            }
        }

        return [$from, $to];
    }

    /** @return array<int, array{0: int, 1: int}> the slice cut at a separator outside any bracket */
    private function split(array $slice, string $separator): array
    {
        [$from, $to] = $slice;
        $parts = [];
        $start = $from;
        $depth = 0;
        for ($i = $from; $i < $to; $i++) {
            $type = $this->t[$i][0];
            if ($this->opens($type)) {
                $depth++;
            } elseif (in_array($type, [')', ']', '}'], true)) {
                $depth--;
            } elseif ($depth === 0 && $type === $separator) {
                $parts[] = [$start, $i];
                $start = $i + 1;
            }
        }
        $parts[] = [$start, $to];

        return $parts;
    }

    private function find(array $slice, int|string $type): ?int
    {
        $depth = 0;
        for ($i = $slice[0]; $i < $slice[1]; $i++) {
            $t = $this->t[$i][0];
            if ($depth === 0 && $t === $type) {
                return $i;
            }
            if ($this->opens($t)) {
                $depth++;
            } elseif (in_array($t, [')', ']', '}'], true)) {
                $depth--;
            }
        }

        return null;
    }

    /** Where the expression starting here ends: a semicolon, or a comma or bracket that closes outside it. */
    private function statementEnd(int $from): int
    {
        $depth = 0;
        for ($i = $from; $i < $this->n; $i++) {
            $type = $this->t[$i][0];
            if ($this->opens($type)) {
                $depth++;
            } elseif (in_array($type, [')', ']', '}'], true)) {
                if ($depth === 0) {
                    return $i;
                }
                $depth--;
            } elseif ($depth === 0 && ($type === ';' || $type === ',')) {
                return $i;
            }
        }

        return $this->n;
    }

    private function close(int $open): int
    {
        $depth = 0;
        for ($i = $open; $i < $this->n; $i++) {
            $type = $this->t[$i][0];
            if ($this->opens($type)) {
                $depth++;
            } elseif (in_array($type, [')', ']', '}'], true)) {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return $this->n - 1;
    }

    private function opens(int|string $type): bool
    {
        return in_array($type, ['(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE], true);
    }

    private static function unquote(string $literal): string
    {
        $quote = $literal[0] ?? '';
        $body = substr($literal, 1, -1);

        return $quote === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $body) : stripcslashes($body);
    }
}
