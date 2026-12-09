<?php

declare(strict_types=1);

namespace App\Services;

final class IndustryTemplateCatalog
{
    /**
     * Returns all 8 multi-industry starter chatbot blueprints (100% rule-based, zero external AI).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            [
                'id' => 'real_estate',
                'sector' => 'Real Estate & Property',
                'tagline' => 'Listings, specs, amenities, floor plans & site visits',
                'default_name' => 'Property Concierge Assistant',
                'description' => 'Showcases residential properties, construction specs, amenities, floor plans, pricing, and site visit scheduling.',
                'website_url' => 'https://realty.example.com',
                'welcome_message' => 'Welcome! Ask me about available properties, property details, amenities, floor plans, pricing, or booking a site visit.',
                'fallback_message' => 'Let our senior property advisor share exact inventory and brochures with you. Leave your contact details below.',
                'no_match_message' => 'I do not have that specific unit detail saved yet. Share your contact info and our advisor will call you back.',
                'matching_threshold' => 68,
                'primary_color' => '#1D4ED8',
                'secondary_color' => '#EFF6FF',
                'input_placeholder' => 'Ask about properties, amenities, or floor plans...',
                'suggested_questions' => [
                    'What properties are currently available?',
                    'Tell me the property details and specifications',
                    'What amenities are included in the project?',
                    'Can you share the floor plans and carpet area?',
                ],
                'categories' => [
                    ['name' => 'Properties & Pricing', 'description' => 'Available inventory, tower options, and starting prices'],
                    ['name' => 'Amenities & Lifestyle', 'description' => 'Clubhouse, pool, fitness, security, and green spaces'],
                    ['name' => 'Floor Plans & Layouts', 'description' => '2 BHK, 3 BHK, and 4 BHK carpet areas and room layouts'],
                    ['name' => 'Location & Site Visits', 'description' => 'Connectivity, payment plans, and sample flat tours'],
                ],
                'qas' => [
                    [
                        'category' => 'Properties & Pricing',
                        'question' => 'What properties are currently available?',
                        'answer' => "Available Residential Developments:\n• Skyline Heights — 2 & 3 BHK Luxury Apartments from \$420,000 (Possession: Q4 2027)\n• Emerald Park Villas — 4 BHK Private Garden Villas from \$890,000 (Ready to Move)\n• Harborview Penthouses — 3 & 4 BHK Sky Penthouses from \$1.35M (Limited units)",
                        'keywords' => 'properties, available, listings, apartments, villas, penthouses, projects, buy home',
                    ],
                    [
                        'category' => 'Properties & Pricing',
                        'question' => 'Tell me the property details and specifications',
                        'answer' => "Property Details & Construction Specifications:\n• Structure: RERA-approved earthquake-resistant RCC frame with double-glazed acoustic windows\n• Interiors: Italian marble living/dining flooring, wooden master bedroom flooring, 10.5 ft ceilings\n• Kitchen & Smart Home: Modular kitchen with quartz countertops, smart video door phone, biometric lock\n• Parking & Title: 2 covered EV-ready parking bays per unit and clear freehold title",
                        'keywords' => 'property details, specifications, specs, construction, interior, parking, rera, freehold',
                    ],
                    [
                        'category' => 'Amenities & Lifestyle',
                        'question' => 'What amenities are included in the project?',
                        'answer' => "Community Amenities (25+ lifestyle features):\n• Heated rooftop infinity swimming pool & deck\n• 12,000 sq. ft. clubhouse with indoor gym, yoga studio & spa\n• Landscaped podium park, 1.2 km jogging track & kids play arena\n• Co-working business lounge, mini theatre & EV charging stations\n• 24/7 3-tier gated security, CCTV & 100% power backup",
                        'keywords' => 'amenities, clubhouse, swimming pool, gym, security, facilities, park, lifestyle',
                    ],
                    [
                        'category' => 'Floor Plans & Layouts',
                        'question' => 'Can you share the floor plans and carpet area?',
                        'answer' => "Floor Plans & Carpet Area Breakdown:\n• 2 BHK Classic (1,180 sq. ft. carpet): Living/dining, 2 bedrooms, 2 baths, wide balcony, utility deck\n• 3 BHK Grand (1,640 sq. ft. carpet): Corner living room, 3 bedrooms, 3 baths, walk-in wardrobe, study nook, dual balconies\n• 4 BHK Villa (2,850 sq. ft. carpet): Double-height foyer, 4 en-suite bedrooms, private lawn, terrace lounge & staff room",
                        'keywords' => 'floor plan, floor plans, carpet area, layout, dimensions, 2 bhk, 3 bhk, 4 bhk, sqft',
                    ],
                    [
                        'category' => 'Location & Site Visits',
                        'question' => 'Where is the project located and how do I book a site visit?',
                        'answer' => "Location & Site Visit Details:\n• Prime Waterfront District — 5 mins to International School & Hospital, 8 mins to Metro, 12 mins to Business Park\n• Sample flat tours and guided visits run daily 10:00 AM – 7:00 PM\n• Click \"Contact Team\" below to reserve your private tour",
                        'keywords' => 'location, address, connectivity, metro, site visit, tour, sample flat, schedule visit',
                    ],
                ],
            ],
            [
                'id' => 'ecommerce',
                'sector' => 'E-Commerce & Retail',
                'tagline' => 'Shipping, returns, tracking & wholesale',
                'default_name' => 'Storefront Support Assistant',
                'description' => 'Handles order tracking, delivery windows, returns/exchanges, and wholesale pricing.',
                'website_url' => 'https://shop.example.com',
                'welcome_message' => 'Hi! Ask me about shipping times, order tracking, returns, or wholesale pricing.',
                'fallback_message' => 'I do not have an exact answer for that yet. Leave your email and our support team will follow up.',
                'no_match_message' => 'I could not find a matching store policy answer. Share your email below and we will reply shortly.',
                'matching_threshold' => 70,
                'primary_color' => '#1E40AF',
                'secondary_color' => '#E2E8F0',
                'input_placeholder' => 'Ask about shipping, returns, or tracking...',
                'suggested_questions' => [
                    'What are your shipping times?',
                    'How do I return or exchange an item?',
                    'How can I track my order?',
                ],
                'categories' => [
                    ['name' => 'Shipping & Tracking', 'description' => 'Delivery speeds, carriers, and package tracking'],
                    ['name' => 'Returns & Warranty', 'description' => 'Refund eligibility, exchanges, and warranty coverage'],
                ],
                'qas' => [
                    [
                        'category' => 'Shipping & Tracking',
                        'question' => 'What are your shipping times?',
                        'answer' => "Shipping & Delivery Windows:\n• Orders placed before 2 PM ship same business day\n• Standard Ground: 3–5 business days (Free over \$75)\n• Express Air: 1–2 business days",
                        'keywords' => 'shipping, delivery, transit time, express, free shipping',
                    ],
                    [
                        'category' => 'Returns & Warranty',
                        'question' => 'How do I return or exchange an item?',
                        'answer' => "30-Day Hassle-Free Returns:\n• Unused items in original packaging qualify within 30 days\n• Prepaid return labels available in our Returns Portal\n• Refunds settle in 3–5 business days",
                        'keywords' => 'return, refund, exchange, send back, 30 days',
                    ],
                    [
                        'category' => 'Shipping & Tracking',
                        'question' => 'How can I track my order?',
                        'answer' => "Order Tracking:\n• Live tracking link emailed as soon as your order dispatches\n• Check status anytime under My Account -> Orders",
                        'keywords' => 'track, tracking, order status, package',
                    ],
                ],
            ],
            [
                'id' => 'healthcare',
                'sector' => 'Healthcare & Clinic',
                'tagline' => 'Appointments, clinic hours, insurance & labs',
                'default_name' => 'Clinic Patient Desk Assistant',
                'description' => 'Guides patients on appointments, specialist departments, accepted insurance, hours, and lab reports.',
                'website_url' => 'https://clinic.example.com',
                'welcome_message' => 'Hello! Ask me about booking an appointment, clinic hours, accepted insurance, or lab reports.',
                'fallback_message' => 'For specific clinical guidance, please leave your contact details for our front desk.',
                'no_match_message' => 'Leave your contact info below and our care coordinator will call you back.',
                'matching_threshold' => 68,
                'primary_color' => '#0F766E',
                'secondary_color' => '#F0FDFA',
                'input_placeholder' => 'Ask about appointments, insurance, or hours...',
                'suggested_questions' => [
                    'How do I book a doctor appointment?',
                    'What are your clinic hours and emergency services?',
                    'Which insurance plans do you accept?',
                ],
                'categories' => [
                    ['name' => 'Appointments & Hours', 'description' => 'Scheduling, walk-ins, and consultation timings'],
                    ['name' => 'Insurance & Lab Services', 'description' => 'Coverage plans, diagnostics, and reports'],
                ],
                'qas' => [
                    [
                        'category' => 'Appointments & Hours',
                        'question' => 'How do I book a doctor appointment?',
                        'answer' => "Appointment Booking:\n• Same-day consultations across General Medicine, Pediatrics, Cardiology, and Dermatology\n• Both in-clinic and video tele-consultations offered\n• Click \"Contact Team\" with your preferred date to confirm a slot",
                        'keywords' => 'appointment, book doctor, consultation, schedule visit',
                    ],
                    [
                        'category' => 'Appointments & Hours',
                        'question' => 'What are your clinic hours and emergency services?',
                        'answer' => "Clinic Timings:\n• Mon–Fri: 8:00 AM – 8:00 PM | Sat: 9:00 AM – 5:00 PM\n• Urgent Care walk-in desk open daily until 10:00 PM",
                        'keywords' => 'hours, timings, open, emergency, urgent care, walk in',
                    ],
                    [
                        'category' => 'Insurance & Lab Services',
                        'question' => 'Which insurance plans do you accept?',
                        'answer' => "Accepted Insurance:\n• Cashless billing with major PPO/HMO networks\n• Transparent self-pay packages available at reception",
                        'keywords' => 'insurance, coverage, cashless, billing, medicare, insurance plans',
                    ],
                    [
                        'category' => 'Insurance & Lab Services',
                        'question' => 'How can I access my lab results and reports?',
                        'answer' => "Diagnostics & Lab Reports:\n• Routine panels ready within 12–24 hours\n• Reports upload directly to your Patient Portal with SMS notification",
                        'keywords' => 'lab results, blood test, report, diagnostics',
                    ],
                ],
            ],
            [
                'id' => 'education',
                'sector' => 'Education & Institute',
                'tagline' => 'Courses, fees, scholarships & demo classes',
                'default_name' => 'Admissions & Course Advisor',
                'description' => 'Helps prospective students explore courses, tuition fees, batch timings, scholarships, and demo classes.',
                'website_url' => 'https://academy.example.com',
                'welcome_message' => 'Welcome! Ask me about courses, tuition fees, scholarships, batch schedules, or a free demo class.',
                'fallback_message' => 'An academic counselor can answer your specific admission query. Share your details below.',
                'no_match_message' => 'Leave your contact info below for a callback from Admissions.',
                'matching_threshold' => 68,
                'primary_color' => '#4338CA',
                'secondary_color' => '#EEF2FF',
                'input_placeholder' => 'Ask about courses, fees, or admissions...',
                'suggested_questions' => [
                    'What courses and programs do you offer?',
                    'What are the tuition fees and scholarship options?',
                    'How do I register for a free demo class?',
                ],
                'categories' => [
                    ['name' => 'Programs & Admissions', 'description' => 'Curriculum tracks, eligibility, and enrollment'],
                    ['name' => 'Fees & Schedules', 'description' => 'Tuition installments, scholarships, and batch timings'],
                ],
                'qas' => [
                    [
                        'category' => 'Programs & Admissions',
                        'question' => 'What courses and programs do you offer?',
                        'answer' => "Available Certification Programs:\n• Full-Stack Web Engineering (24 weeks)\n• Data Analytics & Business Intelligence (16 weeks)\n• Digital Marketing & Growth Strategy (12 weeks)\n• UI/UX Product Design Bootcamp (14 weeks)",
                        'keywords' => 'courses, programs, syllabus, curriculum, certifications, admissions',
                    ],
                    [
                        'category' => 'Fees & Schedules',
                        'question' => 'What are the tuition fees and scholarship options?',
                        'answer' => "Tuition & Scholarships:\n• Tuition ranges from \$1,200 to \$2,800 with 0% monthly EMI installments\n• Merit scholarships up to 25% off for qualifying applicants",
                        'keywords' => 'fees, tuition, cost, scholarship, emi, financial aid',
                    ],
                    [
                        'category' => 'Programs & Admissions',
                        'question' => 'How do I register for a free demo class?',
                        'answer' => "Free Demo Session:\n• Live interactive workshops run every Wednesday & Saturday\n• Click \"Contact Team\" to reserve your free seat",
                        'keywords' => 'demo class, trial, free workshop, register, enroll',
                    ],
                ],
            ],
            [
                'id' => 'hospitality',
                'sector' => 'Hospitality & Hotel',
                'tagline' => 'Room rates, check-in, dining & airport transfers',
                'default_name' => 'Hotel Guest Concierge',
                'description' => 'Assists guests with room types, nightly rates, check-in/out times, spa/pool amenities, and airport transfers.',
                'website_url' => 'https://hotel.example.com',
                'welcome_message' => 'Welcome! Ask me about room rates, check-in times, hotel amenities, dining, or airport transfers.',
                'fallback_message' => 'Our 24/7 front desk will gladly assist with your reservation request. Leave your details below.',
                'no_match_message' => 'Leave your contact info below and our Reservations Desk will reach out.',
                'matching_threshold' => 68,
                'primary_color' => '#B45309',
                'secondary_color' => '#FFFBEB',
                'input_placeholder' => 'Ask about rooms, check-in, or amenities...',
                'suggested_questions' => [
                    'What room types and nightly rates are available?',
                    'What are your check-in and check-out times?',
                    'What hotel amenities and dining options do you have?',
                ],
                'categories' => [
                    ['name' => 'Rooms & Reservations', 'description' => 'Suite options, rates, and check-in policies'],
                    ['name' => 'Amenities & Transfers', 'description' => 'Dining, pool, spa, parking, and events'],
                ],
                'qas' => [
                    [
                        'category' => 'Rooms & Reservations',
                        'question' => 'What room types and nightly rates are available?',
                        'answer' => "Room Categories & Nightly Rates:\n• Deluxe King / Twin — from \$165/night incl. breakfast\n• Executive Ocean Suite — from \$285/night with lounge access\n• Presidential Penthouse Suite — from \$540/night",
                        'keywords' => 'rooms, suites, rates, price, tariff, booking, reservation',
                    ],
                    [
                        'category' => 'Rooms & Reservations',
                        'question' => 'What are your check-in and check-out times?',
                        'answer' => "Check-In & Check-Out:\n• Standard Check-In: 2:00 PM | Standard Check-Out: 11:00 AM\n• Early check-in and late check-out available on request",
                        'keywords' => 'check in, check out, early checkin, late checkout, luggage',
                    ],
                    [
                        'category' => 'Amenities & Transfers',
                        'question' => 'What hotel amenities and dining options do you have?',
                        'answer' => "Hotel Amenities & Dining:\n• Outdoor heated pool, wellness spa & 24-hour fitness center\n• All-day bistro, rooftop grill & 24-hour room service\n• Complimentary Wi-Fi, valet parking & airport sedan transfers",
                        'keywords' => 'amenities, breakfast, restaurant, dining, spa, pool, airport, parking',
                    ],
                ],
            ],
            [
                'id' => 'restaurant',
                'sector' => 'Restaurant & Cafe',
                'tagline' => 'Menu, dietary options, reservations & catering',
                'default_name' => 'Restaurant Host Assistant',
                'description' => 'Answers diner questions on menu highlights, dietary options, table reservations, hours, and catering.',
                'website_url' => 'https://bistro.example.com',
                'welcome_message' => 'Welcome! Ask me about our menu, dietary options, table reservations, opening hours, or catering.',
                'fallback_message' => 'Our restaurant host would love to help with special requests. Leave your details below.',
                'no_match_message' => 'Leave your contact info below and our host will get back to you.',
                'matching_threshold' => 68,
                'primary_color' => '#B91C1C',
                'secondary_color' => '#FEF2F2',
                'input_placeholder' => 'Ask about menu, reservations, or hours...',
                'suggested_questions' => [
                    'What are your signature dishes and dietary options?',
                    'How do I reserve a table?',
                    'What are your opening hours and parking details?',
                ],
                'categories' => [
                    ['name' => 'Menu & Dietary', 'description' => 'Signature dishes, allergens, and vegan options'],
                    ['name' => 'Reservations & Events', 'description' => 'Table bookings, hours, delivery, and catering'],
                ],
                'qas' => [
                    [
                        'category' => 'Menu & Dietary',
                        'question' => 'What are your signature dishes and dietary options?',
                        'answer' => "Menu Highlights & Dietary Care:\n• Wood-fired flatbreads, truffle risotto, herb-crusted sea bass & tiramisu\n• Dedicated Vegan, Vegetarian, Gluten-Free, and Nut-Free menu sections",
                        'keywords' => 'menu, dishes, food, vegan, vegetarian, gluten free, allergy',
                    ],
                    [
                        'category' => 'Reservations & Events',
                        'question' => 'How do I reserve a table?',
                        'answer' => "Table Reservations:\n• Walk-ins welcome for lunch; reservations recommended for dinner\n• Use \"Contact Team\" with your date, time, and party size",
                        'keywords' => 'reserve, reservation, book table, seating, party size',
                    ],
                    [
                        'category' => 'Reservations & Events',
                        'question' => 'What are your opening hours and parking details?',
                        'answer' => "Opening Hours & Parking:\n• Tue–Thu: 11:30 AM – 10:00 PM | Fri–Sun: 11:00 AM – 11:00 PM\n• Free 2-hour validated garage parking behind the restaurant",
                        'keywords' => 'hours, open, timings, location, parking, catering',
                    ],
                ],
            ],
            [
                'id' => 'saas',
                'sector' => 'SaaS & IT Services',
                'tagline' => 'Plans, onboarding, security & support SLA',
                'default_name' => 'SaaS Sales & Support Bot',
                'description' => 'Handles subscription plans, onboarding timelines, security compliance, and support SLAs.',
                'website_url' => 'https://saas.example.com',
                'welcome_message' => 'Welcome! Ask me about subscription plans, onboarding, security compliance, or support SLAs.',
                'fallback_message' => 'Let me connect you with our solutions engineer. Leave your work email below.',
                'no_match_message' => 'Share your work email below for a direct engineering response.',
                'matching_threshold' => 70,
                'primary_color' => '#0F766E',
                'secondary_color' => '#F0FDFA',
                'input_placeholder' => 'Ask about pricing, onboarding, or security...',
                'suggested_questions' => [
                    'What subscription plans do you offer?',
                    'How long does onboarding take?',
                    'How do you handle security and data privacy?',
                ],
                'categories' => [
                    ['name' => 'Pricing & Onboarding', 'description' => 'Plans, billing discounts, and rollout timelines'],
                    ['name' => 'Security & Support', 'description' => 'Compliance, uptime SLAs, and technical support'],
                ],
                'qas' => [
                    [
                        'category' => 'Pricing & Onboarding',
                        'question' => 'What subscription plans do you offer?',
                        'answer' => "Subscription Tiers:\n• Starter (\$49/mo) | Growth (\$149/mo) | Enterprise (Custom)\n• Annual billing saves 15%",
                        'keywords' => 'pricing, plans, subscription, cost, enterprise, billing',
                    ],
                    [
                        'category' => 'Pricing & Onboarding',
                        'question' => 'How long does onboarding take?',
                        'answer' => "Implementation Timeline:\n• Standard teams go live in 2 business days including data migration and domain verification",
                        'keywords' => 'onboarding, setup, implementation, migration, timeline',
                    ],
                    [
                        'category' => 'Security & Support',
                        'question' => 'How do you handle security and data privacy?',
                        'answer' => "Security & Compliance:\n• TLS 1.3 in transit, AES-256 at rest, strict tenant isolation & SOC 2 Type II / GDPR compliance",
                        'keywords' => 'security, privacy, gdpr, soc2, encryption, sla',
                    ],
                ],
            ],
            [
                'id' => 'finance',
                'sector' => 'Finance & Insurance',
                'tagline' => 'Loans, policies, eligibility & claims',
                'default_name' => 'Financial Advisory Assistant',
                'description' => 'Answers client queries on loans, insurance policies, eligibility documents, claims, and advisor callbacks.',
                'website_url' => 'https://finance.example.com',
                'welcome_message' => 'Hello! Ask me about loan options, insurance policies, required documents, claims, or speaking with an advisor.',
                'fallback_message' => 'A licensed financial advisor can provide tailored guidance. Leave your details below.',
                'no_match_message' => 'Leave your contact info below for personalized rate or policy assistance.',
                'matching_threshold' => 68,
                'primary_color' => '#0369A1',
                'secondary_color' => '#F0F9FF',
                'input_placeholder' => 'Ask about loans, insurance, or claims...',
                'suggested_questions' => [
                    'What loan and insurance products do you offer?',
                    'What documents are required for eligibility?',
                    'How do I file and track an insurance claim?',
                ],
                'categories' => [
                    ['name' => 'Loans & Policies', 'description' => 'Home loans, business credit, and insurance plans'],
                    ['name' => 'Eligibility & Claims', 'description' => 'KYC documents, approval timelines, and claim support'],
                ],
                'qas' => [
                    [
                        'category' => 'Loans & Policies',
                        'question' => 'What loan and insurance products do you offer?',
                        'answer' => "Core Financial Products:\n• Home & Property Mortgages starting from 6.45% APR\n• SME Business Credit Lines & Equipment Financing\n• Term Life, Health, Auto & Commercial Property Insurance",
                        'keywords' => 'loans, mortgage, insurance, policy, products, interest rate',
                    ],
                    [
                        'category' => 'Eligibility & Claims',
                        'question' => 'What documents are required for eligibility?',
                        'answer' => "Documentation Checklist:\n• Government photo ID & address proof\n• Last 3 months salary slips or 2 years tax returns\n• Last 6 months bank statements",
                        'keywords' => 'documents, eligibility, kyc, paperwork, requirements',
                    ],
                    [
                        'category' => 'Eligibility & Claims',
                        'question' => 'How do I file and track an insurance claim?',
                        'answer' => "Fast-Track Claim Settlement:\n• Submit claim details within 48 hours via our Claims Desk\n• 94% of verified claims settle within 5 business days",
                        'keywords' => 'claim, settlement, reimbursement, track claim, advisor',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $id): ?array
    {
        $clean = trim($id);
        if ($clean === '') {
            return null;
        }
        foreach (self::all() as $tpl) {
            if ($tpl['id'] === $clean) {
                return $tpl;
            }
        }
        return null;
    }
}
