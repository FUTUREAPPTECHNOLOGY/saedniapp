<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Traits\WebResponse;

abstract class BaseWebController extends Controller
{
    use WebResponse;
}
