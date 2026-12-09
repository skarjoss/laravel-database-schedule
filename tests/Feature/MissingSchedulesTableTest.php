<?php

namespace RobersonFaria\DatabaseSchedule\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule as BaseSchedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RobersonFaria\DatabaseSchedule\Tests\TestCase;

class MissingSchedulesTableTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database-schedule.cache.enabled', false);
    }

    public function testTheScheduleResolvesWhenTheSchedulesTableDoesNotExist()
    {
        Schema::drop(config('database-schedule.table.schedules'));

        Log::spy();

        $this->app->forgetInstance(BaseSchedule::class);

        $schedule = $this->app->make(BaseSchedule::class);

        $this->assertInstanceOf(BaseSchedule::class, $schedule);
        $this->assertCount(0, $schedule->events());
        Log::shouldNotHaveReceived('warning');
    }
}
