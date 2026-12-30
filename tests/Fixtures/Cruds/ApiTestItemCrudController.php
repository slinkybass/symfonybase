<?php

namespace App\Tests\Fixtures\Cruds;

use App\Controller\Admin\AbstractCrudController;
use App\Tests\Fixtures\Entity\ApiTestItem;

/** Registers `crud_apiTestItem*` in the test kernel permission scan. */
class ApiTestItemCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ApiTestItem::class;
    }
}
