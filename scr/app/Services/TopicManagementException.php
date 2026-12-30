<?php
namespace App\Services;
final class TopicManagementException extends \RuntimeException
{
    public function __construct(string $message,public int $status=400,public array $fields=[]){parent::__construct($message);}
}
