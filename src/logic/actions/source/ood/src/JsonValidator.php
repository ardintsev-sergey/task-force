<?php

namespace ha;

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
    return count($this->errors) > 1;
  }


  public function setRules(array $rules): void
  {
    $this->rules = $rules;
  }

  protected function validate(): void
  {
    $json = $this->validatedObject->getValues();

    if (!json_encode($json)) {
      $this->errors[] = 'Некорректный формат JSON';
    }
  }
}
