<?php

namespace RobersonFaria\DatabaseSchedule\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RobersonFaria\DatabaseSchedule\Tests\Support\SecondConnectionSchedule;
use RobersonFaria\DatabaseSchedule\Tests\TestCase;

class CustomModelConnectionTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database.connections.second', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('database-schedule.model', SecondConnectionSchedule::class);
        $app['config']->set('database-schedule.cache.enabled', false);
    }

    public function testSchedulesAreLoadedFromTheConnectionOfTheConfiguredModel()
    {
        // The package table does not exist on the default connection.
        Schema::drop(config('database-schedule.table.schedules'));

        Schema::connection('second')->create('second_schedules', function (Blueprint $table) {
            $table->increments('id');
            $table->string('command');
            $table->string('expression')->default('* * * * *');
            $table->boolean('status')->default(true);
            $table->text('params')->nullable();
            $table->text('options')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        SecondConnectionSchedule::create([
            'command' => 'inspire',
            'expression' => '* * * * *',
            'status' => true,
        ]);

        $this->app->forgetInstance(\Illuminate\Console\Scheduling\Schedule::class);

        $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);

        $events = collect($schedule->events())->filter(function ($event) {
            return strpos($event->command, 'inspire') !== false;
        });

        $this->assertCount(1, $events);
    }
}
