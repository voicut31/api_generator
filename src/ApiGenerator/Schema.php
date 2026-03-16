<?php
/**
 * Created by PhpStorm.
 * User: Voicu Tibea
 * Date: 2019-01-21
 * Time: 17:22
 */

namespace ApiGenerator;

use InvalidArgumentException;

/**
 * Class Schema
 * @package ApiGenerator
 */
class Schema
{
    /**
     * @var
     */
    private $conn;

    /**
     * Schema constructor.
     *
     * @param $conn
     */
    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /**
     * Get tables
     *
     * @return mixed
     */
    public function getTables()
    {
        return $this->conn->getSchemaManager()->listTableNames();
    }

    /**
     * Get table columns
     *
     * @param $table
     * @return mixed
     */
    public function getTableColumns($table)
    {
        $table = $this->assertValidModule($table);
        return $this->conn->getSchemaManager()->listTableColumns($table);
    }

    /**
     * Get the results
     *
     * @param $module
     * @return mixed
     */
    public function getResults($module)
    {
        $module = $this->assertValidModule($module);

        return $this->conn
            ->createQueryBuilder()
            ->select('*')
            ->from($module)
            ->execute()
            ->fetchAll();
    }

    /**
     * Get the result based on id
     *
     * @param $module
     * @param $id
     * @return mixed
     */
    public function getResult($module, $id)
    {
        $module = $this->assertValidModule($module);

        return $this->conn
            ->createQueryBuilder()
            ->select('*')
            ->from($module)
            ->where('id = :id')
            ->setParameter('id', $id)
            ->execute()
            ->fetchAll();
    }

    /**
     * Insert a new record
     *
     * @param $module
     * @param $params
     * @return mixed
     */
    public function insert($module, $params)
    {
        $module = $this->assertValidModule($module);
        $params = $this->filterInputParams($module, $params);

        $query = $this->conn
            ->createQueryBuilder()
            ->insert($module);

        $paramIndex = 0;
        foreach ($params as $column => $value) {
            $paramName = 'insert_' . $paramIndex++;
            $query->setValue($column, ':' . $paramName);
            $query->setParameter($paramName, $value);
        }

        return $query->execute();
    }

    /**
     * Update a record
     *
     * @param $module
     * @param $id
     * @param $params
     * @return mixed
     */
    public function update($module, $id, $params)
    {
        $module = $this->assertValidModule($module);
        $params = $this->filterInputParams($module, $params);

        $queryBuilder = $this->conn->createQueryBuilder();

        $query = $queryBuilder
            ->update($module);

        $paramIndex = 0;
        foreach ($params as $column => $value) {
            $paramName = 'update_' . $paramIndex++;
            $query->set($column, ':' . $paramName);
            $query->setParameter($paramName, $value);
        }

        $q = $query->where('id = :id')
            ->setParameter('id', (int)$id);

        return $q->execute();
    }

    /**
     * Delete a record
     *
     * @param $module
     * @param $id
     * @return mixed
     */
    public function delete($module, $id)
    {
        $module = $this->assertValidModule($module);

        return $this->conn
            ->createQueryBuilder()
            ->delete($module)
            ->where('id = :id')
            ->setParameter('id', $id)
            ->execute();
    }

    /**
     * Prevent SQL injection through dynamic table names.
     *
     * @param string $module
     * @return string
     */
    private function assertValidModule($module)
    {
        if (!is_string($module) || !preg_match('/^[A-Za-z0-9_]+$/', $module)) {
            throw new InvalidArgumentException('Invalid module name');
        }

        if (!in_array($module, $this->getTables(), true)) {
            throw new InvalidArgumentException('Unknown module');
        }

        return $module;
    }

    /**
     * Keep only real table columns and reject suspicious keys.
     *
     * @param string $module
     * @param mixed $params
     * @return array
     */
    private function filterInputParams($module, $params)
    {
        if (!is_array($params)) {
            throw new InvalidArgumentException('Payload must be an object');
        }

        $columns = array_keys($this->getTableColumns($module));
        $allowed = array_flip($columns);
        $safeParams = [];

        foreach ($params as $key => $value) {
            if (!is_string($key)) {
                continue;
            }

            if (!preg_match('/^[A-Za-z0-9_]+$/', $key)) {
                continue;
            }

            if (!isset($allowed[$key])) {
                continue;
            }

            $safeParams[$key] = $value;
        }

        if (count($safeParams) === 0) {
            throw new InvalidArgumentException('No valid columns in payload');
        }

        return $safeParams;
    }
}
