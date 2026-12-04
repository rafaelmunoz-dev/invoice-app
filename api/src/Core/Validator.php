<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Small fluent validator for request data.
 *
 * Example:
 *   $v = (new Validator($data))->required('email', 'Email')->email('email', 'Email');
 *   if ($v->fails()) { Response::error('...', 422, $v->errors()); }
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    public function required(string $field, string $label): self
    {
        if (trim($this->value($field)) === '') {
            $this->addError($field, "$label is required.");
        }

        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "$label must be a valid email address.");
        }

        return $this;
    }

    public function min(string $field, int $length, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && mb_strlen($value) < $length) {
            $this->addError($field, "$label must be at least $length characters.");
        }

        return $this;
    }

    public function max(string $field, int $length, string $label): self
    {
        if (mb_strlen($this->value($field)) > $length) {
            $this->addError($field, "$label may not be longer than $length characters.");
        }

        return $this;
    }

    /**
     * Check the format with a regular expression, e.g. for an IBAN. Empty values are skipped,
     * use required() if the field must be filled.
     */
    public function pattern(string $field, string $regex, string $message): self
    {
        $value = $this->value($field);
        if ($value !== '' && preg_match($regex, $value) !== 1) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function same(string $field, string $other, string $label): self
    {
        if ($this->value($field) !== $this->value($other)) {
            $this->addError($field, "$label does not match.");
        }

        return $this;
    }

    /**
     * Add an error that the rules above can't check, e.g. "email already registered".
     */
    public function addError(string $field, string $message): void
    {
        // Keep only the first error per field.
        $this->errors[$field] ??= $message;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Fields should be strings. An array or a number from JSON counts as empty,
     * so "required" fails and the controller never gets a type it can't handle.
     */
    private function value(string $field): string
    {
        $value = $this->data[$field] ?? '';

        return is_string($value) ? $value : '';
    }
}
