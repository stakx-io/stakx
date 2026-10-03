<?php declare(strict_types=1);

/**
 * @copyright 2018 Vladimir Jimenez
 * @license   https://github.com/stakx-io/stakx/blob/master/LICENSE.md MIT
 */

namespace allejo\stakx\FrontMatter;

use __;
use allejo\stakx\FrontMatter\Exception\YamlUnsupportedVariableException;
use allejo\stakx\FrontMatter\Exception\YamlVariableUndefinedException;
use allejo\stakx\Utilities\ArrayUtilities;
use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Exception;

/**
 * The parser tasked with sanitizing and evaluating Front Matter of its variables.
 *
 * stakx's Front Matter has support for "primitive" and "complex" variables. Primitive variables are variables defined
 * through Front Matter itself whereas complex variables are injected from other sources (e.g. site's main
 * _config.yml file).
 *
 * ## Primitive Variables
 *
 * **Syntax**: `{{variableName}}`
 *
 * **Example**
 *
 * ```yaml
 * ---
 * variableName: Hello
 * output: {{variableName}} world! # "Hello world!"
 * ---
 * ```
 *
 * ## Complex Variables
 *
 * **Syntax**: `{{site.section.value}}`
 *
 * **Example**
 *
 * ```yaml
 * # _config.yml
 *
 * title: stakx's site
 * someParent:
 *   nestedValue: Toast
 * ```
 *
 * ```yaml
 * ---
 * output: Hello from, {{site.title}} # "Hello from, stakx's site"
 * title: I want {{site.someParent.nestedValue}} # "I want Toast"
 * ---
 * ```
 *
 * ## Migration from Old Syntax (pre-0.3.0)
 *
 * The parser automatically transforms the old syntax:
 * - `%variable` → `{{variable}}`
 * - `%{variable.name}` → `{{variable.name}}`
 *
 * @since 0.3.0 Introduce new syntax for variables and deprecate old syntax. Old syntax will still be supported for
 *              backwards compatibility, but support will be dropped in 0.4.0.
 * @since 0.2.0 Add support for complex variables.
 * @since 0.1.0
 */
class FrontMatterParser
{
    public const string ANY_VARIABLE = '/(?<!\\\){{\s*([a-zA-Z\.]+)\s*}}/';

    /**
     * The RegEx used to identify Front Matter variables.
     */
    public const string VARIABLE_DEF = '/(?<!\\\){{\s*([a-zA-Z]+)\s*}}/';

    /**
     * The RegEx used to identify special variables.
     */
    public const string ARRAY_DEF = '/(?<!\\\){{\s*([a-zA-Z\.]+)\s*}}/';

    /**
     * A list of special fields in the Front Matter that will support expansion.
     *
     * @var string[]
     */
    private static array $expandableFields = ['permalink'];

    /**
     * Whether or not an field was expanded into several values.
     *
     * Only fields specified in $expandableFields will cause this value to be set to true
     */
    private bool $expansionUsed = false;

    /**
     * The current depth of the recursion for evaluating nested arrays in the Front Matter.
     */
    private int $nestingLevel = 0;

    /**
     * The current hierarchy of the keys that are being evaluated.
     *
     * Since arrays can be nested, we'll keep track of the keys up until the current depth. This information is used for
     * error reporting
     *
     * @var array<int, int|string>
     */
    private array $yamlKeys = [];

    /**
     * The entire Front Matter block; evaluation will happen in place.
     *
     * @var array<mixed>
     */
    private array $frontMatter;

    /**
     * YAML data that is being imported from external sources.
     *
     * @var array<string, mixed>
     */
    private array $complexVariables = [];

    /**
     * @param array<mixed>         $rawFrontMatter The array representation of a document's Front Matter
     * @param array<string, mixed> $specialKeys    front Matter variables defined manually, which will override any values defined
     *                                             through Front Matter
     */
    public function __construct(array &$rawFrontMatter, private readonly array $specialKeys = [])
    {
        $this->frontMatter = &$rawFrontMatter;
    }

    /**
     * Make complex variables available to parser.
     */
    /**
     * @param array<string, mixed> $yaml
     */
    public function addComplexVariables(array $yaml): void
    {
        $this->complexVariables = array_merge($this->complexVariables, $yaml);
    }

    /**
     * Transform old FrontMatter variable syntax to new syntax.
     *
     * This static helper function converts:
     * - %variable to {{variable}}
     * - %{variable.name} to {{variable.name}}
     *
     * @param string $input The input string containing old syntax
     *
     * @return string The transformed string with new syntax
     */
    public static function transformVariableSyntax(string $input): string
    {
        // Transform %{variable.name} to {{variable.name}} first (to avoid conflicts with %variable)
        $input = preg_replace_callback('/(?<!\\\)%\{([a-zA-Z][a-zA-Z0-9_\.]*[a-zA-Z0-9_]?)\}/', fn ($matches): string => '{{' . $matches[1] . '}}', $input);

        // Transform %variable to {{variable}} (only match word characters, end at word boundary)
        return preg_replace_callback('/(?<!\\\)%([a-zA-Z][a-zA-Z0-9_]*)/', fn ($matches): string => '{{' . $matches[1] . '}}', $input);
    }

    /**
     * Quote plain YAML values that start with `{{` so they are not parsed as flow mappings.
     */
    public static function unsafeTransformAutoAddQuotes(string $input): string
    {
        return preg_replace_callback(
            '/^(\s*(?:-\s+|[^:#\n]+:\s+))(\{\{.*?)\s*$/m',
            static fn (array $m): string => $m[1] . "'" . str_replace("'", "''", $m[2]) . "'",
            $input
        );
    }

    /**
     * Trigger the parsing functionality. The given array will be evaluated in place.
     */
    public function parse(): void
    {
        $this->handleSpecialFrontMatter();
        $this->evaluateBlock($this->frontMatter);
    }

    /**
     * True if any fields were expanded in the FrontMatter block.
     */
    public function hasExpansion(): bool
    {
        return $this->expansionUsed;
    }

    //
    // Special FrontMatter fields
    //

    /**
     * Special treatment for some FrontMatter variables.
     */
    private function handleSpecialFrontMatter(): void
    {
        $this->handleSpecialKeys();
        $this->handleDateField();
    }

    /**
     * Merge in the special keys with the existing FrontMatter.
     */
    private function handleSpecialKeys(): void
    {
        $this->frontMatter = array_merge($this->frontMatter, $this->specialKeys);
    }

    /**
     * Special treatment for the `date` field in FrontMatter that creates three new variables: year, month, day.
     */
    private function handleDateField(): void
    {
        if (!isset($this->frontMatter['date']))
        {
            return;
        }

        $date = &$this->frontMatter['date'];
        $itemDate = $this->guessDateTime($date);

        if ($itemDate !== false)
        {
            $this->frontMatter['date'] = $itemDate->format('U');
            $this->frontMatter['year'] = $itemDate->format('Y');
            $this->frontMatter['month'] = $itemDate->format('m');
            $this->frontMatter['day'] = $itemDate->format('d');
        }
    }

    //
    // Evaluation
    //

    /**
     * Evaluate an array as Front Matter.
     *
     * @param array<mixed> $yaml
     */
    private function evaluateBlock(array &$yaml): void
    {
        ++$this->nestingLevel;

        foreach ($yaml as $key => &$value)
        {
            $this->yamlKeys[$this->nestingLevel] = $key;
            $keys = implode('.', $this->yamlKeys);

            if (in_array($key, self::$expandableFields, true))
            {
                $value = $this->evaluateExpandableField($keys, $value);
            }
            elseif (is_array($value))
            {
                $this->evaluateBlock($value);
            }
            elseif (is_string($value))
            {
                $value = $this->evaluateBasicType($keys, $value);
            }
            elseif ($value instanceof DateTimeInterface)
            {
                $value = $this->castDateTimeTimezone($value->format('U'));
            }
        }

        --$this->nestingLevel;
        $this->yamlKeys = [];
    }

    /**
     * Evaluate an expandable field.
     *
     * @param string|string[] $fmStatement
     *
     * @return array<ExpandedValue[]|string>
     */
    private function evaluateExpandableField(string $key, array|string $fmStatement): array
    {
        if (!is_array($fmStatement))
        {
            $fmStatement = [$fmStatement];
        }

        $wip = [];

        foreach ($fmStatement as $statement)
        {
            $value = $this->evaluateBasicType($key, $statement, true);

            // Only continue expansion if there are Front Matter variables remain in the string, this means there'll be
            // Front Matter variables referencing arrays
            $expandingVars = $this->findFrontMatterVariables($value);
            if (!empty($expandingVars))
            {
                $value = $this->evaluateArrayType($key, $value, $expandingVars);
            }

            $wip[] = $value;
        }

        return $wip;
    }

    /**
     * Convert a string or an array into an array of ExpandedValue objects created through "value expansion".
     *
     * @param string                             $frontMatterKey     The current hierarchy of the Front Matter keys being used
     * @param array<ExpandedValue|string>|string $expandableValue    The Front Matter value that will be expanded
     * @param string[]                           $arrayVariableNames The Front Matter variable names that reference arrays
     *
     * @throws YamlUnsupportedVariableException If a multidimensional array is given for value expansion
     *
     * @return ExpandedValue[]
     */
    private function evaluateArrayType(string $frontMatterKey, array|string $expandableValue, array $arrayVariableNames): array
    {
        if (!is_array($expandableValue))
        {
            $expandableValue = [$expandableValue];
        }

        $this->expansionUsed = true;

        foreach ($arrayVariableNames as $variable)
        {
            $variableValue = $this->getVariableValue($frontMatterKey, $variable);

            if (ArrayUtilities::is_multidimensional($variableValue))
            {
                throw new YamlUnsupportedVariableException("Yaml array expansion is not supported with multidimensional arrays with `{$variable}` for key `{$frontMatterKey}`");
            }

            $wip = [];

            foreach ($expandableValue as &$statement)
            {
                foreach ($variableValue as $value)
                {
                    $evaluatedValue = ($statement instanceof ExpandedValue) ? clone $statement : new ExpandedValue($statement);

                    $evaluatedValue->setEvaluated($this->replaceVariable($variable, $value, $evaluatedValue->getEvaluated()));
                    $evaluatedValue->setIterator($variable, $value);

                    $wip[] = $evaluatedValue;
                }
            }

            $expandableValue = $wip;
        }

        return $expandableValue;
    }

    /**
     * Evaluate an string for FrontMatter variables and replace them with the corresponding values.
     *
     * @param string $key          The key of the Front Matter value
     * @param string $string       The string that will be evaluated
     * @param bool   $ignoreArrays When set to true, an exception won't be thrown when an array is found with the
     *                             interpolation
     *
     * @throws YamlUnsupportedVariableException A FrontMatter variable is not an int, float, or string
     *
     * @return string The final string with variables evaluated
     */
    private function evaluateBasicType(string $key, string $string, bool $ignoreArrays = false): string
    {
        $variables = $this->findFrontMatterVariables($string);

        foreach ($variables as $variable)
        {
            $value = $this->getVariableValue($key, $variable);

            if (is_array($value) || is_bool($value))
            {
                if ($ignoreArrays)
                {
                    continue;
                }

                throw new YamlUnsupportedVariableException("Yaml variable `{$variable}` for `{$key}` is not a supported data type.");
            }

            $string = $this->replaceVariable($variable, $value, $string);
        }

        return $string;
    }

    //
    // Variable management
    //

    /**
     * Get an array of FrontMatter variables in the specified string that need to be interpolated.
     *
     * @return string[]
     */
    private function findFrontMatterVariables(string $string): array
    {
        preg_match_all(self::ANY_VARIABLE, $string, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * Get the value of a FM variable.
     *
     * @param string $key     The FM key that is being currently evaluated (used solely for a helpful error message)
     * @param string $varName The variable name we're searching for without the `%`
     *
     * @throws YamlVariableUndefinedException when variable is not defined
     */
    private function getVariableValue(string $key, string $varName): mixed
    {
        $isPrimitive = !str_contains($varName, '.');
        $variableVal = null;

        if ($isPrimitive)
        {
            $variableVal = __::get($this->frontMatter, $varName);
        }
        else
        {
            $variableVal = __::get($this->complexVariables, $varName);
        }

        if ($variableVal === null)
        {
            throw new YamlVariableUndefinedException("Yaml variable `{$varName}` is not defined for: {$key}");
        }

        return $variableVal;
    }

    /**
     * Replace every `{{ variable }}` occurrence (with optional inner whitespace) in a string.
     */
    private function replaceVariable(string $variableName, mixed $value, string $subject): string
    {
        $pattern = sprintf('/(?<!\\\){{\s*%s\s*}}/', preg_quote($variableName, '/'));

        return preg_replace_callback($pattern, static fn (): string => (string)$value, $subject);
    }

    //
    // Utility functions
    //

    private function castDateTimeTimezone(float|int|string $epochTime): DateTime|false
    {
        $value = DateTime::createFromFormat('U', (string)$epochTime);

        return $value === false ? false : $value->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    private function guessDateTime(mixed $guess): DateTimeInterface|false
    {
        if ($guess instanceof DateTimeInterface)
        {
            return $guess;
        }

        if (is_numeric($guess))
        {
            return $this->castDateTimeTimezone($guess);
        }

        try
        {
            return new DateTime($guess);
        }
        catch (Exception)
        {
            return false;
        }
    }
}
