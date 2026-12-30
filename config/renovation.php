<?php

/*
|--------------------------------------------------------------------------
| Renovations service (/renovations/)
|--------------------------------------------------------------------------
| public = false: the page works at its own address (for the client's review) but search engines are told to skip it and it is not in the
| menu, footer or sitemaps. Set RENOVATIONS_PUBLIC=true in .env (then Admin > System > Clear cache) to launch it everywhere at once.
*/

return [
    'public' => (bool) env('RENOVATIONS_PUBLIC', false),

    // answers offered by the form: value => label (the server accepts these values only)
    'roles' => ['homeowner' => 'Homeowner', 'contractor' => 'Contractor', 'designer' => 'Designer', 'other' => 'Other'],
    'types' => ['kitchen' => 'Kitchen', 'bathroom' => 'Bathroom', 'pantry' => 'Pantry', 'deck' => 'Deck', 'extension' => 'Extension', 'living' => 'Living space', 'exterior' => 'Exterior'],
    'support' => ['layouts' => 'Layouts', 'visuals' => '3D visuals', 'millwork' => 'Cabinetry or millwork details', 'permit' => 'Permit drawings', 'unsure' => 'Not sure yet'],
    'editable' => ['recommend' => 'Recommend for me', 'autocad' => 'AutoCAD', 'rayon' => 'Rayon'],
    'measured' => ['yes' => 'Yes', 'partial' => 'Partial', 'no' => 'Not yet'],
    'details_available' => ['yes' => 'Yes, both', 'partial' => 'Some of them', 'no' => 'Not yet'],
    'deck_work' => ['new' => 'New deck', 'replacement' => 'Replacement', 'alteration' => 'Alteration'],
    'permit_stage' => ['not_started' => 'Not started', 'preparing' => 'Preparing to submit', 'submitted' => 'Submitted, waiting', 'comments' => 'Comments received', 'unsure' => 'Not sure'],
    'area_units' => ['sqft' => 'sq ft', 'sqm' => 'm²'],

    // upload rules (the server enforces them; the page repeats them for quick feedback)
    'max_files' => 5,
    'max_file_mb' => 10,
    'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'dwg'],
];
