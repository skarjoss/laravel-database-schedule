<?php

namespace RobersonFaria\DatabaseSchedule\Tests\Support;

use RobersonFaria\DatabaseSchedule\Models\Schedule;

class SecondConnectionSchedule extends Schedule
{
    protected $connection = 'second';

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->table = 'second_schedules';
    }
}
