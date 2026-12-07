<?php
// The 24 labels the model was trained on (fixed by the dataset)
function resume_categories()
{
    return [
        'ACCOUNTANT', 'ADVOCATE', 'AGRICULTURE', 'APPAREL', 'ARTS', 'AUTOMOBILE',
        'AVIATION', 'BANKING', 'BPO', 'BUSINESS-DEVELOPMENT', 'CHEF', 'CONSTRUCTION',
        'CONSULTANT', 'DESIGNER', 'DIGITAL-MEDIA', 'ENGINEERING', 'FINANCE', 'FITNESS',
        'HEALTHCARE', 'HR', 'INFORMATION-TECHNOLOGY', 'PUBLIC-RELATIONS', 'SALES', 'TEACHER',
    ];
}

// "INFORMATION-TECHNOLOGY" -> "Information Technology" (HR and BPO stay uppercase)
function pretty_category($label)
{
    $label = (string) $label;
    if (in_array($label, ['HR', 'BPO'], true)) {
        return $label;
    }
    return ucwords(strtolower(str_replace('-', ' ', $label)));
}