<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Single-institution mode
    |--------------------------------------------------------------------------
    |
    | true  = ONE academy runs the whole site (its branding on the public
    |         homepage + Studio, demo leads auto-assigned to it, public
    |         institute registration disabled). This is the Phase-2.5
    |         "single institution" deployment.
    | false = SaaS mode: multiple institutes can register and use the
    |         dashboard. Flip this env var to convert — all data already
    |         carries institute_id scoping. See docs/SINGLE-TO-SAAS.md.
    |
    */

    'single_institute' => env('LEARMY_SINGLE_INSTITUTE', true),

    // Which institute is "the" institution in single mode. Null = the
    // oldest active institute record.
    'primary_institute_slug' => env('LEARMY_PRIMARY_INSTITUTE_SLUG'),
];
