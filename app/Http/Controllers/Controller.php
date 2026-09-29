<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests;

    // Este archivo debe existir para que los demás controladores funcionen.
    // En Laravel 11 suele venir vacío o abstracto.
}