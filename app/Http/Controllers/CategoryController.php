<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends MasterDataController
{
    protected string $model = Category::class;
    protected string $table = 'categories';
    protected string $foreignKey = 'category_id';
    protected string $routeBase = 'categories';
    protected string $label = 'Kategori';
}
