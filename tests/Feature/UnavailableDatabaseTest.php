<?php

namespace RobersonFaria\DatabaseSchedule\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule as BaseSchedule;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\Log;
use Orchestra\Testbench\TestCase;
use PDOException;
use RobersonFaria\DatabaseSchedule\DatabaseScheduleApplicationServiceProvider;
use RobersonFaria\DatabaseSchedule\DatabaseSchedulingServiceProvider;

class UnavailableDatabaseTest extends TestCase
{
    /**
     * add the package provider
     *
     * @param $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [
            DatabaseSchedulingServiceProvider::class,
            DatabaseScheduleApplicationServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Simulates an unreachable database server without depending on the network:
        // the connection object is built fine, but establishing the PDO fails.
        $this->app['db']->extend('unavailable', function ($config) {
            return new MySqlConnection(function () {
                throw new PDOException('SQLSTATE[HY000] [2002] Connection refused');
            }, $config['database'], $config['prefix'] ?? '', $config);
        });
    }

    /**
     * Define environment setup.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'unavailable');
        $app['config']->set('database.connections.unavailable', [
            'driver' => 'unavailable',
            'database' => 'unavailable',
            'prefix' => '',
        ]);
        $app['config']->set('database-schedule.cache.enabled', false);
    }

    public function testTheScheduleResolvesWhenTheDatabaseIsUnavailable()
    {
        Log::spy();

        $this->app->forgetInstance(BaseSchedule::class);

        $schedule = $this->app->make(BaseSchedule::class);

        $this->assertInstanceOf(BaseSchedule::class, $schedule);
        $this->assertCount(0, $schedule->events());
        Log::shouldHaveReceived('warning')->atLeast()->once();
    }
}
