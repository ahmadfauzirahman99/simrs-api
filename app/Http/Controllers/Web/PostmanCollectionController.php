<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\PostmanCollectionBuilder;
use Symfony\Component\HttpFoundation\Response;

class PostmanCollectionController extends Controller
{
    public function download(): Response
    {
        $collection = PostmanCollectionBuilder::build(baseUrl: url('/'));

        $filename = 'simrs-gateway-bpjs-postman-collection.json';

        return response()->json($collection, 200, [
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Type' => 'application/json',
        ]);
    }
}
