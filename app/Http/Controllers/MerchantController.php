<?php

namespace App\Http\Controllers;

use App\Services\MerchantAccess;
use Illuminate\Http\Request;
use Inertia\Response;

class MerchantController extends Controller
{
    public function __invoke(Request $request, MerchantAccess $access): Response
    {
        abort_unless($access->available($request->user()), 403);

        return inertia('Merchant/Index');
    }
}
