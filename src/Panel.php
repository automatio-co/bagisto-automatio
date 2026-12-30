<?php

namespace Automatio\Bagisto;

/**
 * What the panel above a product needs.
 */
class Panel
{
    /** The texts of the panel that the browser shows. */
    private const LABELS = [
        'research', 'describe', 'check', 'read', 'researchHint', 'describeHint', 'checkHint', 'readHint', 'start',
        'starting', 'working', 'reading', 'lost', 'again', 'copy', 'copied', 'insert', 'inserted', 'fresh', 'credits', 'note',
    ];

    /**
     * @param  \Webkul\Product\Models\Product  $product
     */
    public static function data($product): array
    {
        $labels = [];

        foreach (self::LABELS as $name) {
            $labels[$name] = trans('automatio::app.panel.'.$name);
        }

        return [
            'canSetUp' => bouncer()->hasPermission('settings.automatio'),
            'labels' => $labels,
            'ready' => Settings::key() !== '',
            'url' => route('admin.automatio.ask', ['automatio_product' => $product->id]),
        ];
    }
}
