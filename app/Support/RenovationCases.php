<?php

namespace App\Support;

/**
 * Renovation case studies (/renovations/{slug}/), from the client's seven concept studies (30 Dec 2026).
 * Headlines and opening lines are the client's own words. Pictures are built by tools/build-reno-cases.mjs.
 * These are concepts: never describe them as built work, and no places or client names.
 *
 * blocks: ['title', 'text', 'rows' => [[ [picture, caption, alt], … ], …]]   pictures in one row share one height.
 *         'options' instead of rows: columns of [label, [picture, alt], [plan, alt]].
 */
class RenovationCases
{
    public static function all(): array
    {
        return [
            'open-plan-residence-renovation' => [
                'img' => 'open-plan',
                'kind' => 'Renovation concept',
                'title' => 'Open-plan residence.',
                'lead' => 'Reimagined in pale oak, soft stone and warm, understated finishes.',
                'seo' => ['Open-Plan Residence Renovation in 3D | Architive', 'An open-plan renovation concept: kitchen, living and bedroom 3D visuals with the floor plan, a before photo and the material palette.'],
                'alt' => '3D visual of a renovated open-plan living room with a stone kitchen island and oak floor',
                'facts' => ['Project' => 'Interior renovation', 'Spaces' => 'Kitchen, living, bedroom', 'Shown' => 'Floor plan, before photo, 3D visuals, materials'],
                'space' => 'living',
                'blocks' => [
                    ['title' => 'Kitchen and living', 'text' => 'A stone island faces the living space, with the open stair left in view.', 'rows' => [[
                        ['plan', 'Floor plan', 'Floor plan of the residence with living, kitchen and bedrooms'],
                        ['kitchen', 'Kitchen', '3D visual of the new kitchen island looking across to the open stair'],
                    ]]],
                    ['title' => 'Bedroom', 'text' => 'A low oak platform bed, soft lantern light and filtered daylight.', 'rows' => [[
                        ['bedroom', 'Bedroom', '3D visual of a calm bedroom with a low oak platform bed and pendant lanterns'],
                        ['before', 'Before', 'The living space before the renovation'],
                    ]]],
                ],
            ],
            'rear-extension-kitchen-snug' => [
                'img' => 'brick-garden',
                'kind' => 'Renovation and extension concept',
                'title' => 'Space to gather.',
                'lead' => 'A garden-facing kitchen and snug, reimagined as one connected space.',
                'seo' => ['Rear Extension Kitchen and Snug: Plans and 3D | Architive', 'A rear extension concept for a kitchen and snug: existing and proposed floor plans, rear elevation, 3D visuals and a material palette.'],
                'alt' => '3D visual of a brick house with a flat-roofed rear extension and bi-fold doors to the garden',
                'facts' => ['Project' => 'Rear extension', 'Spaces' => 'Kitchen, snug, dining', 'Shown' => 'Existing and proposed plans, elevation, 3D visuals, materials'],
                'space' => 'extension',
                'blocks' => [
                    ['title' => 'Existing and proposed', 'text' => 'A rear extension makes room for the kitchen and snug, with a utility and shower room beside the new dining area.', 'rows' => [[
                        ['plan-existing', 'Existing plan', 'Existing ground floor plan with a narrow dining kitchen and garden'],
                        ['plan-proposed', 'Proposed plan', 'Proposed ground floor plan with a rear extension holding a kitchen, snug, utility and shower room'],
                    ]]],
                    ['title' => 'Material and detail', 'text' => 'Brickwork to match the house, a flat roof with two roof lights, and bi-fold doors to the patio.', 'rows' => [[
                        ['elevation', 'Proposed rear elevation', 'Proposed rear elevation drawing with notes on roof lights, membrane, coping, doors and brickwork'],
                        ['garden-doors', 'From the garden', '3D visual of the new brick extension with three-panel glazed doors'],
                    ]]],
                ],
            ],
            'glazed-side-return-extension' => [
                'img' => 'glazed-rear',
                'kind' => 'Renovation and extension concept',
                'title' => 'Room for light.',
                'lead' => 'A glazed side return reimagines the connection between the home and garden.',
                'seo' => ['Glazed Side Return Extension: Plans and 3D | Architive', 'A glazed side return concept: proposed floor plan, before photos with site measurements, 3D visuals in two kinds of light and materials.'],
                'alt' => '3D visual of the rear of a pale blue house with a glazed side return and garden doors',
                'facts' => ['Project' => 'Side return extension', 'Spaces' => 'Interior and garden', 'Shown' => 'Proposed plan, before photos, 3D visuals, materials'],
                'space' => 'extension',
                'blocks' => [
                    ['title' => 'Space, reworked', 'text' => 'A glazed roof fills the narrow side return. The plan also adds a WC and a paved patio.', 'rows' => [[
                        ['plan-proposed', 'Proposed floor plan', 'Proposed floor plan with a glazed side return, new WC and paved patio'],
                        ['roof-view', 'The glazed roof from above', '3D visual from above showing the black-framed glazed roof over the side return'],
                    ]]],
                    ['title' => 'Before', 'text' => 'The rear of the house, with the measurements taken on site.', 'rows' => [[
                        ['before-side', 'Side return', 'The narrow side return before the work'],
                        ['before-rear', 'Rear, measured', 'The rear of the house before the work, marked with measurements'],
                    ]]],
                    ['title' => 'Light and detail', 'text' => 'The new room, seen in two kinds of light.', 'rows' => [[
                        ['interior', 'Soft daylight', '3D visual of the bright new interior under the glazed roof'],
                        ['interior-morning', 'Low sun', 'The same interior with low sun casting shadows across the wall'],
                    ]]],
                ],
            ],
            'bathroom-renovation-layouts' => [
                'img' => 'stone-bathroom',
                'kind' => 'Bathroom renovation concept',
                'title' => 'A quieter ritual.',
                'lead' => 'Three layouts explore a bathroom renovation in warm stone and soft light.',
                'seo' => ['Bathroom Renovation Layouts: Three 3D Options | Architive', 'Three bathroom layout options with floor plans and 3D visuals in warm stone, plus the before photo and material palette.'],
                'alt' => '3D visual of a bathroom with a freestanding bath, warm stone tiles and a frosted window',
                'facts' => ['Project' => 'Bathroom renovation', 'Spaces' => 'One bathroom, three layouts', 'Shown' => 'Three plans, before photo, 3D visuals, materials'],
                'space' => 'bathroom',
                'blocks' => [
                    ['title' => 'Three ways to rework the space', 'text' => 'Options one and two work within the existing 3.88 m² room. Option three grows it to 5.11 m².', 'options' => [
                        ['Option 1', ['option-1', 'Option one: bath under the window, basin and toilet along one wall'], ['option-1-plan', 'Floor plan of option one']],
                        ['Option 2', ['option-2', 'Option two: bath along the long wall with a shower curtain'], ['option-2-plan', 'Floor plan of option two']],
                        ['Option 3', ['option-3', 'Option three: a larger room seen from the bath towards the door'], ['option-3-plan', 'Floor plan of option three']],
                    ]],
                    ['title' => 'Before and reimagined', 'text' => 'The existing bathroom, and the new room seen from the window side.', 'rows' => [[
                        ['before', 'Before', 'The white-tiled bathroom before the renovation'],
                        ['entrance-view', 'Reimagined', '3D visual of the new bathroom with a timber door, towel rail and stone tiles'],
                    ]]],
                ],
            ],
            'gabled-facade-exterior-renovation' => [
                'img' => 'gabled-facade',
                'kind' => 'Exterior renovation concept',
                'title' => 'A renewed presence.',
                'lead' => 'A gabled facade and glazed pavilion, reimagined in material and light.',
                'seo' => ['Facade and Glazed Pavilion Renovation Concept | Architive', 'An exterior renovation concept: existing plan, before photos, 3D layout study and facade visuals in day and evening light.'],
                'alt' => '3D visual at dusk of a white gabled house with a lit glazed pavilion',
                'facts' => ['Project' => 'Exterior renovation', 'Spaces' => 'Facade, pavilion, terrace', 'Shown' => 'Existing plan, before photos, 3D layout, exterior views'],
                'space' => 'exterior',
                'blocks' => [
                    ['title' => 'From plan to place', 'text' => 'The existing drawing becomes a 3D layout, with seating inside the pavilion and out on the terrace.', 'rows' => [[
                        ['plan-existing', 'Existing plan', 'Existing floor plan with the study area outlined'],
                        ['layout-3d', '3D layout study', 'Cutaway 3D layout with interior rooms, seating and a terrace with parasols'],
                    ]]],
                    ['title' => 'Before', 'text' => 'The house and pavilion as they stood.', 'rows' => [[
                        ['before-pavilion', 'The pavilion', 'The timber pavilion with a mossy roof before the renovation'],
                        ['before-street', 'From the street', 'The gabled house and pavilion from the street corner before the renovation'],
                    ]]],
                    ['title' => 'Material and light', 'text' => 'The proposal in daylight, with a tiled pavilion roof, timber frames and dark window surrounds.', 'rows' => [[
                        ['day-view', 'Daylight view', '3D visual in daylight of the white gabled house and timber pavilion with a red tiled roof'],
                    ]]],
                ],
            ],
            'kitchen-living-rear-extension' => [
                'img' => 'connected-living',
                'kind' => 'Renovation and extension concept',
                'title' => 'Room to connect.',
                'lead' => 'A rear extension and lowered kitchen walls reconnect everyday living.',
                'seo' => ['Kitchen and Living Rear Extension Concept | Architive', 'A rear extension with lowered kitchen walls: existing floor plan, before photos, 3D visuals of the new kitchen and living space, and materials.'],
                'alt' => '3D visual of a brick and render house with a single-storey rear extension and glazed doors',
                'facts' => ['Project' => 'Rear extension', 'Spaces' => 'Kitchen, living, dining', 'Shown' => 'Existing plan, before photos, 3D visuals, materials'],
                'space' => 'extension',
                'blocks' => [
                    ['title' => 'Space, reconnected', 'text' => 'From a closed kitchen and a separate conservatory to one open living area.', 'rows' => [[
                        ['plan-existing', 'Existing plan', 'Existing ground floor plan with a small kitchen, dining room and conservatory'],
                        ['living', 'New living space', '3D visual of the new open living space with oak floor and light sofas'],
                    ]]],
                    ['title' => 'Before', 'text' => 'The rooms as they were.', 'rows' => [[
                        ['before-lounge', 'Conservatory', 'The conservatory lounge before the renovation'],
                        ['before-doors', 'Between rooms', 'Doors separating the dining area, conservatory and kitchen before the renovation'],
                        ['before-kitchen', 'Kitchen', 'The small kitchen before the renovation'],
                    ]]],
                    ['title' => 'Material and detail', 'text' => 'A lowered wall keeps the kitchen in view of the living space, in pale cabinetry and oak.', 'rows' => [[
                        ['kitchen', 'New kitchen', '3D visual of the new kitchen behind a half-height wall with pale cabinets'],
                    ]]],
                ],
            ],
            'recreation-lounge-renovation' => [
                'img' => 'recreation-lounge',
                'kind' => 'Renovation concept',
                'title' => 'Recreation lounge.',
                'lead' => 'Reimagined in warm timber, textured stone and tailored storage.',
                'seo' => ['Recreation Lounge Renovation: Plans and 3D | Architive', 'A recreation lounge concept with billiards and fitness: floor plans, 3D visuals of the fireplace wall and games area, and materials.'],
                'alt' => '3D visual of a lounge with a stone fireplace wall, leather sofa and lit shelving',
                'facts' => ['Project' => 'Interior renovation', 'Spaces' => 'Lounge, billiards, fitness', 'Shown' => 'Floor plans, 3D visuals, materials'],
                'space' => 'living',
                'blocks' => [
                    ['title' => 'Billiards and fitness', 'text' => 'One long room holds the lounge, the pool table and the fitness area.', 'rows' => [[
                        ['billiards', 'Games and fitness', '3D visual of a pool table, treadmill and exercise bike beside tall windows'],
                        ['fireplace-wall', 'Fireplace wall', '3D visual of the lounge sofa facing a long linear fireplace and television'],
                    ]]],
                    ['title' => 'Planned to fit', 'text' => 'Built-in storage, a bar area and clear playing room around the table, all set out on plan.', 'rows' => [[
                        ['plan', 'Floor plan', 'Floor plan of the recreation level with lounge, bar area, pool table and terraces'],
                        ['plan-clearances', 'Table clearances', 'Dimensioned plan showing the space around the pool table'],
                    ]]],
                ],
            ],
        ];
    }

    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    public static function img(array $case, string $name): array
    {
        return Portfolio::img("reno/{$case['img']}/{$name}");
    }
}
