<?php

/*
 * Fields on the review form, grouped into sections.
 *
 * - column:  saved to that column of `profiles`; otherwise saved in `details`
 * - lookup:  select box filled from `lookups` of this type
 * - parent:  the select whose value filters this one (caste by religion...)
 */

return [
    'basic' => [
        'title' => 'Basic details',
        'fields' => [
            'first_name' => ['label' => 'First name', 'column' => true, 'required' => true],
            'middle_name' => ['label' => 'Middle name', 'column' => true],
            'last_name' => ['label' => 'Surname', 'column' => true],
            'gender' => ['label' => 'Gender', 'column' => true, 'lookup' => 'gender', 'required' => true],
            'dob' => ['label' => 'Date of birth', 'column' => true, 'type' => 'date'],
            'marital_status' => ['label' => 'Marital status', 'column' => true, 'lookup' => 'marital_status'],
            'height_cm' => ['label' => 'Height', 'column' => true, 'lookup' => 'height'],
        ],
    ],

    'community' => [
        'title' => 'Religion & community',
        'fields' => [
            'religion' => ['label' => 'Religion', 'column' => true, 'lookup' => 'religion'],
            'caste' => ['label' => 'Caste', 'column' => true, 'lookup' => 'caste', 'parent' => 'religion'],
            'sub_caste' => ['label' => 'Sub-caste'],
            'gotra' => ['label' => 'Gotra'],
            'mother_tongue' => ['label' => 'Mother tongue'],
        ],
    ],

    'career' => [
        'title' => 'Education & career',
        'fields' => [
            'education' => ['label' => 'Highest education', 'column' => true, 'lookup' => 'education'],
            'education_details' => ['label' => 'Education details'],
            'occupation' => ['label' => 'Occupation', 'column' => true, 'lookup' => 'occupation'],
            'occupation_details' => ['label' => 'Company / work details'],
            'income' => ['label' => 'Annual income', 'column' => true, 'lookup' => 'income'],
        ],
    ],

    'family' => [
        'title' => 'Family',
        'fields' => [
            'father_name' => ['label' => "Father's name"],
            'father_occupation' => ['label' => "Father's occupation"],
            'mother_name' => ['label' => "Mother's name"],
            'mother_occupation' => ['label' => "Mother's occupation"],
            'brothers' => ['label' => 'Brothers'],
            'sisters' => ['label' => 'Sisters'],
            'family_details' => ['label' => 'Other family details', 'type' => 'textarea', 'wide' => true],
        ],
    ],

    'location' => [
        'title' => 'Location & contact',
        'fields' => [
            'state' => ['label' => 'State', 'column' => true, 'lookup' => 'state'],
            'district' => ['label' => 'District', 'column' => true, 'lookup' => 'district', 'parent' => 'state'],
            'city' => ['label' => 'City / village', 'column' => true],
            'mobile' => ['label' => 'Mobile', 'column' => true, 'type' => 'tel'],
            'email' => ['label' => 'Email', 'column' => true, 'type' => 'email'],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'wide' => true],
        ],
    ],

    'horoscope' => [
        'title' => 'Horoscope',
        'fields' => [
            'birth_time' => ['label' => 'Birth time'],
            'birth_place' => ['label' => 'Birth place'],
            'rashi' => ['label' => 'Rashi'],
            'nakshatra' => ['label' => 'Nakshatra'],
            'manglik' => ['label' => 'Manglik'],
        ],
    ],

    'about' => [
        'title' => 'About & expectations',
        'fields' => [
            'about' => ['label' => 'About', 'type' => 'textarea', 'wide' => true],
            'partner_expectations' => ['label' => 'Partner expectations', 'type' => 'textarea', 'wide' => true],
        ],
    ],
];
