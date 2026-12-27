<?php

return [
    // Use your public domain here, even when testing the site on localhost.
    'url' => rtrim(env('PORTFOLIO_URL', 'https://aayushmankoirala.com.np'), '/').'/',
    'name' => 'Aayushman Koirala',
    // Add public JPG, PNG or WebP photos here. The file name becomes the caption.
    'certificate_path' => public_path('images/certificates'),
    // Only put notes that you want to share publicly in this folder.
    'notes_path' => public_path('files/notes'),
    // The live site uses Cloudflare D1. Set PRINTS_ONLINE=false before building for in-person tickets only.
    'online_prints' => (bool) env('PRINTS_ONLINE', true),
    'title' => 'Aayushman Koirala | Full-Stack Developer in Nepal',
    'description' => 'Explore web projects by Aayushman Koirala, a full-stack developer and BITM student in Nepal working with JavaScript, React, Node.js, SQL and Laravel.',

    // The contact section, footer and search metadata share these details.
    'email' => 'aayushmankoirala123@gmail.com',
    'repository' => 'https://github.com/aayushmankoirala123-hub/Aayushma.dev-Portfoli',
    'social' => [
        'GitHub' => 'https://github.com/aayushmankoirala123-hub',
        'LinkedIn' => 'https://www.linkedin.com/in/aayushman-koirala-b424353ab/',
        'Instagram' => 'https://www.instagram.com/aayushman.koirala.007/',
        'Facebook' => 'https://www.facebook.com/aayushman.koirala',
    ],

    // Optional. Enter a public number with the country code, using digits only.
    'whatsapp' => '',

    // These keys are the names in routes/web.php, shared by the header and footer.
    'navigation' => [
        'home' => 'Home',
        'project' => 'Projects',
        'skills' => 'Skills',
        'certificates' => 'Certificates',
        'notes' => 'Notes',
        'about' => 'About',
        'contact' => 'Contact',
    ],

    // Each public page gets its own search and social preview.
    'pages' => [
        'notes' => [
            'title' => 'Free Class Notes & Daily Quiz | Aayushman Koirala',
            'description' => 'Practice a daily web development question, browse class notes by subject and download PDFs and images for free.',
        ],
        'certificates' => [
            'title' => 'Certificates | Aayushman Koirala',
            'description' => 'Explore Aayushman Koirala’s certificates and the development skills behind his projects.',
        ],
        'lab-prints.create' => [
            'title' => 'Lab report print tickets | Aayushman Koirala',
            'description' => 'Create a lab report print ticket for class, save your code and get a discount when you pay in person at pickup.',
        ],
        'project' => [
            'title' => 'Web Development Projects | Aayushman Koirala',
            'description' => 'Explore Aayushman’s Laravel lab print booking system and portfolio. Read how each project works, which tools he used and what he learned.',
        ],
        'skills' => [
            'title' => 'Full-Stack Development Skills | Aayushman Koirala',
            'description' => 'See how Aayushman works with PHP, Laravel, JavaScript, React, SQL and Git, and what he is learning as a BITM student.',
        ],
        'about' => [
            'title' => 'About Aayushman Koirala | BITM Student in Nepal',
            'description' => 'Meet Aayushman Koirala, a BITM student in Nepal who builds web applications and is looking for a team to learn from.',
        ],
        'contact' => [
            'title' => 'Contact Aayushman Koirala | Web Development',
            'description' => 'Contact Aayushman Koirala about web development internships, junior roles and collaborations. Find his email and professional profiles.',
        ],
    ],
];
