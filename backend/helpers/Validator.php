<?php
declare(strict_types=1);

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $rulesForField = is_array($ruleString) ? $ruleString : explode('|', (string) $ruleString);
            $value = $data[$field] ?? null;
            $isNullable = in_array('nullable', $rulesForField, true);
            $isEmpty = $value === null || $value === '';

            if ($isEmpty && $isNullable) {
                continue;
            }

            foreach ($rulesForField as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }

                if ($rule === 'required' && $isEmpty) {
                    $errors[$field][] = 'This field is required.';
                    continue;
                }

                if ($rule === 'string' && !is_string($value)) {
                    $errors[$field][] = 'Must be a string.';
                    continue;
                }

                if ($rule === 'integer' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$field][] = 'Must be an integer.';
                    continue;
                }

                if ($rule === 'numeric' && !is_numeric($value)) {
                    $errors[$field][] = 'Must be numeric.';
                    continue;
                }

                if ($rule === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[$field][] = 'Must be a valid email address.';
                    continue;
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    $length = is_string($value) ? mb_strlen($value) : (is_numeric($value) ? (int) $value : 0);
                    if ($length < $min) {
                        $errors[$field][] = "Must be at least {$min}.";
                    }
                    continue;
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    $length = is_string($value) ? mb_strlen($value) : (is_numeric($value) ? (int) $value : 0);
                    if ($length > $max) {
                        $errors[$field][] = "Must be at most {$max}.";
                    }
                    continue;
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field][] = 'Invalid value.';
                    }
                    continue;
                }

                if (str_starts_with($rule, 'matches:')) {
                    $compareField = substr($rule, 8);
                    if (($data[$compareField] ?? null) !== $value) {
                        $errors[$field][] = "Must match {$compareField}.";
                    }
                    continue;
                }
            }
        }

        return $errors;
    }

    public static function hasErrors(array $errors): bool
    {
        return !empty($errors);
    }
}
