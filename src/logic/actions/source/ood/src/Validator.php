<?php

interface Validator
{
  /**
   * возвращает список ошибок валидации в виде массива
  
   * @return array
   */

  public function getErrors(): array;

  /**
   * возвращает информацию об итоге валидации
   * @return bool
   */
  public function isValid(): bool;

  /**
   * Устанаавливает список правил валидации
   */
  public function setRules(array $rules): void;
}
