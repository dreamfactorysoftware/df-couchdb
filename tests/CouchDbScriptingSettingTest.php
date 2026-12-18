<?php

use DreamFactory\Core\CouchDb\Models\CouchDbConfig;
use DreamFactory\Core\CouchDb\Services\CouchDb;
use DreamFactory\Core\Exceptions\ServiceUnavailableException;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

/**
 * CouchDB connection strings and cURL options while DF_SCRIPTING_DISABLE turns off all scripting.
 */
class CouchDbScriptingSettingTest extends TestCase
{
    /** @var Container|null */
    protected $previous;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previous = Container::getInstance();
        $app = new Container();
        Container::setInstance($app);
        $app->instance('config', new Repository(['df' => ['scripting' => ['disable' => null]]]));
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);

        parent::tearDown();
    }

    protected function model($dsn, $options)
    {
        $model = new CouchDbConfig();
        $model->setAttribute('dsn', $dsn);
        $model->setAttribute('options', $options);

        return $model;
    }

    protected function assertRefused($dsn, $options, string $message)
    {
        $model = $this->model($dsn, $options);
        try {
            $model->validate($model->getAttributes());
            $this->fail('refused on save: ' . json_encode([$dsn, $options]));
        } catch (ServiceUnavailableException $ex) {
            $this->assertSame($message, $ex->getMessage());
            $this->assertSame(503, $ex->getStatusCode());
        }
        try {
            CouchDb::checkConfigAvailable(['dsn' => $dsn, 'options' => $options]);
            $this->fail('refused on connect: ' . json_encode([$dsn, $options]));
        } catch (ServiceUnavailableException $ex) {
            $this->assertSame($message, $ex->getMessage());
        }
    }

    public function testUnchangedWhenSettingIsNotAll()
    {
        foreach ([null, 'nodejs', 'false'] as $setting) {
            config(['df.scripting.disable' => $setting]);
            $model = $this->model('file:///var/tmp/db', ['db' => 'db', 'curl' => ['CURLOPT_COOKIEJAR' => '/var/tmp/jar']]);
            $this->assertTrue($model->validate($model->getAttributes()));
        }
    }

    public function testRefusedWhenAllScriptingIsDisabled()
    {
        config(['df.scripting.disable' => 'all']);

        foreach ([
                     ['http://couch.example.com:5984/db', null],
                     ['https://user:pass@couch.example.com/db', ['db' => 'db', 'curl' => ['CURLOPT_TIMEOUT' => 5]]],
                     ['{couch_url}', ['db' => 'db', 'curl' => 'not a list']],
                 ] as [$dsn, $options]) {
            $model = $this->model($dsn, $options);
            $this->assertTrue($model->validate($model->getAttributes()), $dsn);
        }

        $this->assertRefused('file:///var/tmp/db', ['db' => 'db'],
            'A connection string without an http or https scheme is not available while all scripting is disabled ' .
            'for this instance. Start the URL with http:// or https://.');
        foreach (['CURLOPT_COOKIEJAR', (string)CURLOPT_SSLENGINE, 'CURLOPT_WRITEFUNCTION'] as $option) {
            $name = is_numeric($option) ? 'CURLOPT_SSLENGINE' : $option;
            $this->assertRefused('http://couch.example.com:5984/db', ['db' => 'db', 'curl' => [$option => 'x']],
                "The cURL option $name is not available while all scripting is disabled for this instance. " .
                'Remove it from the service options.');
        }
    }
}
