<?php

return [
    // Kind of dish. Shown to Google as the recipe category; optional on each recipe.
    'courses' => [
        'main' => 'Main course',
        'soup' => 'Soup and stew',
        'side' => 'Side dish',
        'snack' => 'Snack',
        'breakfast' => 'Breakfast',
        'dessert' => 'Dessert',
        'drink' => 'Drink',
        'sauce' => 'Sauce and condiment',
    ],

    // Heritage of a recipe. The shopper-facing groups come from the recipe's Origin
    // Country (Admin > Recipes); this list also feeds the budget and pantry filters.
    'cuisines' => [
        'west_african' => 'West African',
        'nigerian' => 'Nigerian',
        'ghanaian' => 'Ghanaian',
        'cameroonian' => 'Cameroonian',
        'sudanese' => 'Sudanese',
        'central_african' => 'Central African',
        'east_african' => 'East African',
        'north_african' => 'North African',
        'southern_african' => 'Southern African',
        'caribbean' => 'Caribbean',
        'jamaican' => 'Jamaican',
    ],

    // Origin countries a recipe can be given beyond the countries the shop lists.
    // Choosing one in Admin > Recipes adds it (hidden from the shop's country tiles).
    'extra_countries' => [
        'Algeria' => 'DZ', 'Angola' => 'AO', 'Barbados' => 'BB', 'Benin' => 'BJ', 'Burkina Faso' => 'BF',
        'Congo (DRC)' => 'CD', 'Côte d’Ivoire' => 'CI', 'Cuba' => 'CU', 'Dominican Republic' => 'DO',
        'Egypt' => 'EG', 'Eritrea' => 'ER', 'Ethiopia' => 'ET', 'Gambia' => 'GM', 'Guyana' => 'GY',
        'Haiti' => 'HT', 'Kenya' => 'KE', 'Liberia' => 'LR', 'Mali' => 'ML', 'Morocco' => 'MA',
        'Mozambique' => 'MZ', 'Rwanda' => 'RW', 'Senegal' => 'SN', 'Sierra Leone' => 'SL', 'Somalia' => 'SO',
        'South Africa' => 'ZA', 'Tanzania' => 'TZ', 'Togo' => 'TG', 'Trinidad and Tobago' => 'TT',
        'Uganda' => 'UG', 'Zambia' => 'ZM', 'Zimbabwe' => 'ZW',
    ],

    'max_people' => 20,
];
