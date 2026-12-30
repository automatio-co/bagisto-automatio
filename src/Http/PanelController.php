<?php

namespace Automatio\Bagisto\Http;

use Automatio\Bagisto\Agent\Client;
use Automatio\Bagisto\Agent\Desk;
use Automatio\Bagisto\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Product\Models\Product;

/**
 * Answers the panel. It asks again every few seconds, so no call waits for a task.
 */
class PanelController extends Controller
{
    public function ask(Request $request, Client $client): JsonResponse
    {
        abort_unless(bouncer()->hasPermission('automatio') && bouncer()->hasPermission('catalog.products.edit'), 403);

        $product = Product::query()->findOrFail((int) $request->route('automatio_product'), ['id']);
        $user = auth()->guard('admin')->id();
        $desk = new Desk($client, Settings::key(), "{$user}|product|{$product->id}");

        return new JsonResponse($desk->handle($request->only(['do', 'kind', 'text', 'intent', 'ref'])));
    }
}
