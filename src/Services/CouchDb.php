<?php
namespace DreamFactory\Core\CouchDb\Services;

use DreamFactory\Core\CouchDb\Database\Schema\Schema;
use DreamFactory\Core\CouchDb\Resources\Table;
use DreamFactory\Core\Database\Services\BaseDbService;
use DreamFactory\Core\Exceptions\InternalServerErrorException;
use DreamFactory\Core\Utility\ScriptingSetting;
use PHPOnCouch\CouchClient;

/**
 * CouchDb
 *
 * A service to handle CouchDB NoSQL (schema-less) database
 * services accessed through the REST API.
 */
class CouchDb extends BaseDbService
{
    public function __construct($settings = [])
    {
        parent::__construct($settings);

        $this->setConfigBasedCachePrefix(array_get($this->config, 'db') . ':');
    }

    /**
     * While all scripting is disabled for this instance, refuses a connection string with a scheme other than http or
     * https, and the cURL options (options.curl) that use files, sockets or engines of this instance, set the URL or
     * protocols, or take a callback.
     *
     * @param array $config      Service configuration: dsn and options
     * @param bool  $withLookups Whether the connection string may still hold lookup references, as in a configuration
     *                           being saved
     *
     * @throws \DreamFactory\Core\Exceptions\ServiceUnavailableException
     */
    public static function checkConfigAvailable(array $config, $withLookups = false)
    {
        ScriptingSetting::checkHttpUrl(array_get($config, 'dsn'), 'A connection string', $withLookups);
        $options = array_get($config, 'options');
        ScriptingSetting::checkCurlOptions(is_array($options) ? array_get($options, 'curl') : null);
    }

    public function getResourceHandlers()
    {
        $handlers = parent::getResourceHandlers();

        $handlers[Table::RESOURCE_NAME] = [
            'name'       => Table::RESOURCE_NAME,
            'class_name' => Table::class,
            'label'      => 'Table',
        ];

        return $handlers;
    }

    protected function initializeConnection()
    {
        $dsn = strval(array_get($this->config, 'dsn'));
        if (empty($dsn)) {
            $dsn = 'http://localhost:5984';
        }

        $options = (array)array_get($this->config, 'options', []);
        if (!empty($db = array_get($options, 'db'))) {
            //  Attempt to find db in connection string
            $temp = trim(strstr($dsn, '//'), '/');
            $db = strstr($temp, '/');
            $db = trim($db, '/');
        }

        if (empty($db)) {
            $db = 'default';
        }

        static::checkConfigAvailable(['dsn' => $dsn, 'options' => $options]);
        try {
            $this->dbConn = new CouchClient($dsn, $db, $options);
            /** @noinspection PhpParamsInspection */
            $this->schema = new Schema($this->dbConn);
        } catch (\Exception $ex) {
            throw new InternalServerErrorException("CouchDb Service Exception:\n{$ex->getMessage()}");
        }
    }
}