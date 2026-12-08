<?php

final class Validator
{
    private static $errors = [];

    public static function reset()
    {
        self::$errors = [];
    }

    public static function errors()
    {
        return self::$errors;
    }

    public static function hasErrors()
    {
        return !empty(self::$errors);
    }

    public static function firstError()
    {
        foreach (self::$errors as $message) {
            return $message;
        }

        return null;
    }

    public static function required($value, $field)
    {
        $value = trim((string) $value);

        if ($value === '') {
            self::$errors[$field] = $field . ' is required.';
        }

        return $value;
    }

    public static function email($value, $field = 'Email')
    {
        $value = trim((string) $value);

        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            self::$errors[$field] = 'Enter a valid email address.';
        }

        return $value;
    }

    public static function int($value, $field)
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            self::$errors[$field] = $field . ' must be a whole number.';

            return null;
        }

        return (int) $value;
    }

    public static function date($value, $field)
    {
        return self::dateValue($value, $field, ['Y-m-d']);
    }

    public static function dateTime($value, $field)
    {
        return self::dateValue($value, $field, ['Y-m-d H:i:s', 'Y-m-d\TH:i', 'Y-m-d\TH:i:s']);
    }

    public static function in($value, array $allowed, $field)
    {
        $value = trim((string) $value);

        if (!in_array($value, $allowed, true)) {
            self::$errors[$field] = 'Select a valid ' . strtolower($field) . '.';

            return '';
        }

        return $value;
    }

    public static function password($value, $field = 'Password')
    {
        return self::required($value, $field);
    }

    public static function addError($field, $message)
    {
        self::$errors[$field] = $message;
    }

    private static function dateValue($value, $field, array $formats)
    {
        $value = trim((string) $value);

        if ($value === '') {
            self::$errors[$field] = $field . ' is required.';

            return '';
        }

        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $value);
            if ($date && $date->format($format) === $value) {
                return $value;
            }
        }

        self::$errors[$field] = 'Enter a valid ' . strtolower($field) . '.';

        return '';
    }
}
