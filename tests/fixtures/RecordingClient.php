<?php

namespace DotMailer\Tests\Fixtures;

use DotMailer\Api\Rest\IClient;

class RecordingClient implements IClient
{
    public $requests = array();

    public function __construct($username, $password)
    {
    }

    public function execute($parameters, $responses = array())
    {
        $this->requests[] = $parameters;

        return $parameters[2];
    }
}
