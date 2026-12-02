<?php

namespace ha;

use Override;
use Validator;

class FormValidator extends BaseValidator implements Validator
{
  public function getErrors(): array
  {
    return $this->errors;
  }

  public function isValid(): bool
  {
    $this->validate();
    return empty($this->errors);
  }


  public function setRules(array $rules): void
  {
    $this->rules = $rules;
  }

  protected function validate(): void
  {
    $values = $this->validatedObject->getValues();

    if (empty($values)) {
      $this->errors[] = 'Не найдены значения для валидации';
    }
  }
}
