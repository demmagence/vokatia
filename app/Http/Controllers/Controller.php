<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    /**
     * Menyediakan $this->authorize() untuk otorisasi berbasis Policy di setiap controller.
     */
    use AuthorizesRequests;
}
