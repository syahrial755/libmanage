<?php

namespace App\Http\Controllers;

use App\Models\Author;

class AuthorController extends MasterDataController
{
    protected string $model = Author::class;
    protected string $table = 'authors';
    protected string $foreignKey = 'author_id';
    protected string $routeBase = 'authors';
    protected string $label = 'Penulis';
}
