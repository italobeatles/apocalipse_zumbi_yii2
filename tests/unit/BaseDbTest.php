<?php

namespace tests\unit;

require_once __DIR__ . '/../_support/DatabaseTrait.php';

use Codeception\Test\Unit;
use tests\_support\DatabaseTrait;
use Yii;

abstract class BaseDbTest extends Unit {
    use DatabaseTrait;

    protected function _before(): void {
        parent::_before();
        $this->resetDatabase();
        $this->resetResponse();
    }

    protected function _after(): void {
        // Clean up sqlite file after each test
        $dbFile = Yii::getAlias('@app/runtime/test.db');
        if (file_exists($dbFile)) {
            @unlink($dbFile);
        }
        parent::_after();
    }

    protected function resetResponse(): void {
        Yii::$app->set('response', clone Yii::$app->getResponse());
    }
}
