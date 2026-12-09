<?php

namespace RobersonFaria\DatabaseSchedule\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule as BaseSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RobersonFaria\DatabaseSchedule\Tests\TestCase;

class InvalidSchedulesSchemaTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database-schedule.cache.enabled', false);
    }

    public function testSchemaErrorsAreNotSwallowedAsConnectionFailures()
    {
        $table = config('database-schedule.table.schedules');

        Schema::drop($table);
        Schema::create($table, function (Blueprint $blueprint) {
            $blueprint->increments('id');
            $blueprint->string('command');
            $blueprint->string('expression')->default('* * * * *');
        });

        $this->app->forgetInstance(BaseSchedule::class);

        $this->expectException(QueryException::class);

        $this->app->make(BaseSchedule::class);
    }
}
