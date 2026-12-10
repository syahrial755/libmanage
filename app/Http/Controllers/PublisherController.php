<?php

namespace App\Http\Controllers;

use App\Models\Publisher;

class PublisherController extends MasterDataController
{
    protected string $model = Publisher::class;
    protected string $table = 'publishers';
    protected string $foreignKey = 'publisher_id';
    protected string $routeBase = 'publishers';
    protected string $label = 'Penerbit';
}
