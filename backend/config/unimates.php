<?php

return [
    // A post is deleted automatically this many months after it is published.
    'post_lifetime_months' => 2,

    // The owner gets a warning email this many days before the deletion.
    'expiry_warning_days' => 2,

    // Validity ratings (1-5 stars for "how accurate is this post?").
    'rating_min_count' => 3,          // ratings needed before a post can be called low or accurate
    'low_rating_threshold' => 2.0,    // average below this = unreliable
    'low_rating_days' => 14,          // an unreliable post is deleted this many days after it became low
    'accurate_threshold' => 4.0,      // average at or above this = "rated accurate"
];