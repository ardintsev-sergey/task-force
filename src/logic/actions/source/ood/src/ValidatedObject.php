<?php

namespace ha;

interface ValidatedObject

{
  /** 
   * возвращает список значенией для валидации
   *@return array 
   */

  public function getValues(): array;

  /**   
   *@return string
   */

  public function getName(): string;

  /**
   * @param $data
   */
  public function loadData($data): void;
}
