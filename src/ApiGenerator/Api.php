<?php
/**
 * Created by PhpStorm.
 * User: Voicu Tibea
 * Date: 2019-01-21
 * Time: 17:22
 */

namespace ApiGenerator;

use Error;
use ApiGenerator\Schema;

class Api
{
    const TYPE_INTEGER = 'Integer';
    const TYPE_STRING = 'String';
    const TYPE_TEXT = 'Text';
    const TYPE_DATE_TIME = 'DateTime';

    private $schema;

    private $apiStructure;

    public const AVAILABLE_REQUEST_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    private $requestMethod;

    public function __construct(Schema $schema, $apiStructure)
    {
        $this->schema = $schema;
        $this->apiStructure = $apiStructure;
        $this->requestMethod = $_SERVER['REQUEST_METHOD'];
        if (!in_array($this->requestMethod, self::AVAILABLE_REQUEST_METHODS)){
            throw new Error('Method not available');
        }
    }

    public function response($module, $id, $params)
    {
        if ($module !== null && !isset($this->apiStructure[$module])){
            throw new Error('No module available in the api');
        }

        $this->sendGeneralHeaders();
        switch ($this->requestMethod){
            case 'GET' && $id !== null:
                $data = $this->schema->getResult($module, $id);
                break;
            case 'GET':
                $data = $this->schema->getResults($module);
                break;
            case 'OPTIONS':
                return $this->sendOptionHeaders();
                break;
            case 'POST':
                // Accept both single-object payloads and array-of-objects payloads.
                if (is_array($params) && array_is_list($params)) {
                    foreach ($params as $row) {
                        if (is_array($row)) {
                            $this->schema->insert($module, $row);
                        }
                    }
                } else {
                    $this->schema->insert($module, $params);
                }
                $data = ['message' => 'ok'];
                break;
            case 'PUT':
            case 'PATCH':
                $this->schema->update($module, $id, $params);
                $data = ['message' => 'ok'];
                break;
            case 'DELETE':
                $this->schema->delete($module, $id);
                return $this->sendDeleteHeaders();
                break;
            default:
                break;
        }

        $this->sendJsonResponse($data);
    }

    private function sendJsonResponse($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    private function sendGeneralHeaders()
    {
        // CORS is handled at nginx level.
    }

    private function sendOptionHeaders()
    {
        // CORS is handled at nginx level.
    }

    private function sendDeleteHeaders()
    {
        header('Content-Type: application/json');
    }
}
