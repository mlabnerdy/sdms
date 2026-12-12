<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validator - small, dependency-free input validation for migrated modules.
 *
 *   $v = new Validator($_POST);
 *   $v->required('full_name', 'Full name')->max('full_name', 150, 'Full name');
 *   if ($v->fails()) { ... $v->errors() ... }
 *   $clean = $v->get('full_name');
 */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    public function __construct(private array $input) {}

    public function get(string $field, string $default = ''): string
    {
        $value = $this->input[$field] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function required(string $field, string $label): self
    {
        if ($this->get($field) === '') {
            $this->errors[$field] ??= "$label is required.";
        }
        return $this;
    }

    public function max(string $field, int $length, string $label): self
    {
        if (mb_strlen($this->get($field)) > $length) {
            $this->errors[$field] ??= "$label must be at most $length characters.";
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $v = $this->get($field);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] ??= "$label must be a valid email address.";
        }
        return $this;
    }

    public function date(string $field, string $label): self
    {
        $v = $this->get($field);
        if ($v !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) {
                $this->errors[$field] ??= "$label must be a valid date (YYYY-MM-DD).";
            }
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $v = $this->get($field);
        if ($v !== '' && !in_array($v, $allowed, true)) {
            $this->errors[$field] ??= "$label has an invalid value.";
        }
        return $this;
    }

    public function matches(string $field, string $pattern, string $message): self
    {
        $v = $this->get($field);
        if ($v !== '' && !preg_match($pattern, $v)) {
            $this->errors[$field] ??= $message;
        }
        return $this;
    }

    public function fails(): bool  { return $this->errors !== []; }
    public function errors(): array { return $this->errors; }
}
