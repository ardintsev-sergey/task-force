<?php

namespace ha;

abstract class BaseValidator
{
  protected $errors = [];
  protected $rules = [];
  /**
   * @var ValidatedObject
   */
  protected $validatedObject;

  /**
   * @param ValidatedObject $validatedObject
   */
  public function __construct(ValidatedObject $validatedObject)
  {
    $this->validatedObject = $validatedObject;
  }
  abstract protected function validate(): void;
}
