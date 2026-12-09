-- ChatForge AI - Parent-Before-Child Seed Data
-- Default Admin: admin@chatforge.local / Admin@12345! (must_change_password = 1)

SET NAMES utf8mb4;
USE `chatforge_ai`;

-- 1. Administrator Account
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `status`, `must_change_password`)
VALUES
  (1, 'Platform Administrator', 'admin@chatforge.local', '$2b$12$JMYJH6sA2xr8rj7a1smPN..O8GC5GG9LEOzKdu9bJAx3A2FYC8n/W', 'super_admin', 'active', 1)
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);

-- 2. Isolated Chatbots
INSERT INTO `chatbots` (`id`, `user_id`, `name`, `public_id`, `description`, `website_url`, `welcome_message`, `fallback_message`, `no_match_message`, `matching_threshold`, `status`)
VALUES
  (1, 1, 'Storefront Support Assistant', 'cb_8f3e92a14c7b01d5e29a6f4c', 'Handles shipping, returns, order tracking, and store policies.', 'https://shop.example.com', 'Hi! Ask me about shipping, returns, or tracking your order.', 'I do not have an exact answer for that yet. Leave your email and our support team will follow up.', 'I could not find a matching store policy answer. Would you like to leave your email for support?', 70, 'active'),
  (2, 1, 'B2B Sales Concierge', 'cb_4d1a77c92e8f60b3a15d9e2b', 'Answers pricing tier, annual billing, and onboarding questions.', 'https://b2b.example.com', 'Welcome! Ask about plans, pricing tiers, or team onboarding.', 'Let me connect you with an account specialist. Share your work email below.', 'I do not have a trained answer for that sales inquiry yet. Leave your contact details and our team will reach out.', 72, 'active'),
  (3, 1, 'Skyline Realty Property Concierge', 'cb_9c2e54a81b7f30d6e41a8c3d', 'Real estate assistant showcasing residential properties, specifications, amenities, floor plans, pricing, and site visit scheduling.', 'https://skylinerealty.example.com', 'Welcome to Skyline Realty! Ask me about available properties, property details, amenities, floor plans, or booking a site visit.', 'I would love to have a senior property advisor share exact availability and brochures with you. Please leave your contact details below.', 'I do not have a saved detail for that specific property query yet. Share your details and our real estate advisor will call you back.', 68, 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 3. Isolated Chatbot Settings
INSERT INTO `chatbot_settings` (`chatbot_id`, `primary_color`, `secondary_color`, `header_bg_color`, `text_color`, `chat_bg_color`, `widget_position`, `input_placeholder`, `suggested_questions`, `lead_capture_enabled`, `lead_trigger_mode`)
VALUES
  (1, '#1E40AF', '#E2E8F0', '#0F172A', '#0F172A', '#FFFFFF', 'bottom-right', 'Ask about shipping or returns...', '["What are your shipping times?","How do I return an item?","How can I track my order?"]', 1, 'after_fallback'),
  (2, '#0F766E', '#CCFBF1', '#134E4A', '#0F172A', '#FFFFFF', 'bottom-right', 'Ask about pricing or onboarding...', '["What plans do you offer?","How long does onboarding take?"]', 1, 'manual'),
  (3, '#1D4ED8', '#EFF6FF', '#0F172A', '#0F172A', '#FFFFFF', 'bottom-right', 'Ask about properties, amenities, or floor plans...', '["What properties are currently available?","Tell me the property details and specifications","What amenities are included in the project?","Can you share the floor plans and carpet area?"]', 1, 'after_fallback')
ON DUPLICATE KEY UPDATE `primary_color` = VALUES(`primary_color`), `suggested_questions` = VALUES(`suggested_questions`);

-- 4. Isolated Training Categories
INSERT INTO `training_categories` (`id`, `chatbot_id`, `name`, `slug`, `description`)
VALUES
  (1, 1, 'Shipping & Delivery', 'shipping-delivery', 'Carrier options, transit times, and international delivery'),
  (2, 1, 'Returns & Refunds', 'returns-refunds', 'Return window, exchange steps, and refund timelines'),
  (3, 2, 'Pricing & Billing', 'pricing-billing', 'Subscription tiers, invoices, and volume discounts'),
  (4, 2, 'Security & Onboarding', 'security-onboarding', 'Deployment timelines and data handling'),
  (5, 3, 'Properties & Pricing', 'properties-pricing', 'Available residential towers, villa inventory, and starting prices'),
  (6, 3, 'Amenities & Lifestyle', 'amenities-lifestyle', 'Clubhouse, pool, fitness, security, and green spaces'),
  (7, 3, 'Floor Plans & Layouts', 'floor-plans-layouts', '2 BHK, 3 BHK, and 4 BHK carpet areas and room dimensions'),
  (8, 3, 'Location & Site Visits', 'location-site-visits', 'Connectivity landmarks, payment plans, and sample flat tours')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 5. Isolated Training Data
INSERT INTO `training_data` (`id`, `chatbot_id`, `category_id`, `question`, `normalized_question`, `answer`, `keywords`, `status`, `hit_count`)
VALUES
  (1, 1, 1, 'What are your shipping times?', 'what are your shipping times', 'Standard orders ship within 1 business day and arrive in 3-5 business days across the US. Express 2-day delivery is available at checkout.', 'shipping, delivery, transit time, how long, dispatch', 'active', 142),
  (2, 1, 2, 'How do I return an item?', 'how do i return an item', 'You can return unworn items within 30 days of delivery using our self-service returns portal. Refunds process back to your original payment method in 3-5 business days.', 'return, refund, exchange, send back, 30 days', 'active', 118),
  (3, 1, 1, 'How can I track my order?', 'how can i track my order', 'Once your order leaves our warehouse, we email a tracking link immediately. You can also enter your order number on our Track Order page.', 'track, tracking, order status, where is my package', 'active', 96),
  (4, 2, 3, 'What plans do you offer?', 'what plans do you offer', 'We offer Starter ($49/mo), Growth ($149/mo), and Enterprise custom tiers. Annual billing includes a 15% discount.', 'pricing, plans, cost, subscription, tiers', 'active', 87),
  (5, 2, 4, 'How long does onboarding take?', 'how long does onboarding take', 'Standard team onboarding takes 2 business days, including domain configuration, training import, and widget verification.', 'onboarding, setup, implementation, timeline', 'active', 64),
  (6, 3, 5, 'What properties are currently available?', 'what properties are currently available', 'We currently have 3 signature residential developments open for booking:\n• Skyline Heights — 2 & 3 BHK Luxury Apartments starting at $420,000 (Possession: Q4 2027)\n• Emerald Park Villas — 4 BHK Private Garden Villas starting at $890,000 (Ready to Move)\n• Harborview Penthouses — 3 & 4 BHK Sky Penthouses starting at $1.35M (Limited 6 units)', 'properties, available, listings, apartments, villas, penthouses, projects, buy home', 'active', 134),
  (7, 3, 5, 'Tell me the property details and specifications', 'tell me the property details and specifications', 'Property Details & Construction Specifications:\n• Structure: RERA-registered, earthquake-resistant RCC frame with double-glazed acoustic windows\n• Interiors: Italian marble living/dining flooring, wooden master bedroom flooring, 10.5 ft ceiling height\n• Kitchen & Smart Home: Modular kitchen with quartz countertops, smart video door phone, biometric main lock\n• Parking & Title: 2 covered EV-ready parking bays per residence and clear freehold land title', 'property details, specifications, specs, construction, interior, parking, rera, freehold', 'active', 109),
  (8, 3, 6, 'What amenities are included in the project?', 'what amenities are included in the project', 'Skyline Realty Community Amenities (25+ lifestyle features):\n• Heated rooftop infinity swimming pool & sunken deck\n• 12,000 sq. ft. clubhouse with indoor gym, yoga studio & spa\n• Landscaped central podium park, 1.2 km jogging track & kids play arena\n• Co-working business lounge, mini theatre & EV charging stations\n• 24/7 3-tier gated security, CCTV surveillance & 100% power backup', 'amenities, clubhouse, swimming pool, gym, security, facilities, park, lifestyle', 'active', 128),
  (9, 3, 7, 'Can you share the floor plans and carpet area?', 'can you share the floor plans and carpet area', 'Floor Plans & Carpet Area Breakdown:\n• 2 BHK Classic (1,180 sq. ft. carpet): Living/dining (19x12 ft), 2 bedrooms, 2 baths, wide deck balcony, utility area\n• 3 BHK Grand (1,640 sq. ft. carpet): Corner living room (22x14 ft), 3 bedrooms, 3 baths, walk-in wardrobe, study nook, dual balconies\n• 4 BHK Emerald Villa (2,850 sq. ft. carpet): Double-height foyer, 4 en-suite bedrooms, private lawn, terrace lounge & staff room', 'floor plan, floor plans, carpet area, layout, dimensions, 2 bhk, 3 bhk, 4 bhk, sq ft, sqft', 'active', 151),
  (10, 3, 8, 'What is the payment plan and home loan availability?', 'what is the payment plan and home loan availability', 'Payment Plan & Financing Options:\n• Booking amount: 10% on allotment with zero hidden brokerage\n• Flexible 20:80 construction-linked payment plan (20% down, 80% on possession)\n• Pre-approved home loans available from leading banks starting at 6.45% APR with dedicated loan desk assistance', 'payment plan, price, home loan, mortgage, emi, down payment, financing, booking amount', 'active', 82),
  (11, 3, 8, 'Where is the project located and how do I book a site visit?', 'where is the project located and how do i book a site visit', 'Location & Site Visit Details:\n• Prime Waterfront Business District — 5 mins to International School & Hospital, 8 mins to Central Metro, 12 mins to Tech Park\n• Guided site visits and sample flat tours run daily from 10:00 AM to 7:00 PM\n• Click "Contact Team" below with your preferred day and we will reserve a complimentary chauffeur pickup', 'location, address, connectivity, metro, site visit, tour, sample flat, schedule visit', 'active', 94)
ON DUPLICATE KEY UPDATE `question` = VALUES(`question`), `answer` = VALUES(`answer`);

-- 6. Seeded Conversations
INSERT INTO `conversations` (`id`, `chatbot_id`, `conversation_token`, `visitor_id`, `visitor_name`, `visitor_email`, `status`)
VALUES
  (1, 1, 'conv_a1b2c3d4e5f60718', 'vis_9012a', 'Maya Patel', 'maya.patel@example.com', 'resolved'),
  (2, 2, 'conv_b2c3d4e5f6071829', 'vis_8841b', 'Daniel Brooks', 'd.brooks@acme.example.com', 'open'),
  (3, 3, 'conv_c3d4e5f60718293a', 'vis_7721c', 'Priya Sharma', 'priya.sharma@example.com', 'open')
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

-- 7. Seeded Messages
INSERT INTO `messages` (`id`, `conversation_id`, `chatbot_id`, `sender_type`, `message`, `matched_training_id`, `match_score`, `match_type`)
VALUES
  (1, 1, 1, 'visitor', 'What are your shipping times?', NULL, NULL, NULL),
  (2, 1, 1, 'bot', 'Standard orders ship within 1 business day and arrive in 3-5 business days across the US.', 1, 100.00, 'exact_question'),
  (3, 2, 2, 'visitor', 'What plans do you offer?', NULL, NULL, NULL),
  (4, 2, 2, 'bot', 'We offer Starter ($49/mo), Growth ($149/mo), and Enterprise custom tiers.', 4, 100.00, 'exact_question'),
  (5, 3, 3, 'visitor', 'Can you share the floor plans and carpet area?', NULL, NULL, NULL),
  (6, 3, 3, 'bot', 'Floor Plans & Carpet Area Breakdown: 2 BHK Classic (1,180 sq. ft.), 3 BHK Grand (1,640 sq. ft.), and 4 BHK Emerald Villa (2,850 sq. ft.).', 9, 100.00, 'exact_question')
ON DUPLICATE KEY UPDATE `message` = VALUES(`message`);

-- 8. Seeded Leads
INSERT INTO `leads` (`id`, `chatbot_id`, `conversation_id`, `name`, `email`, `phone`, `message`, `status`)
VALUES
  (1, 2, 2, 'Daniel Brooks', 'd.brooks@acme.example.com', '+1-555-0142', 'Interested in Growth tier for 3 storefronts.', 'qualified'),
  (2, 1, 1, 'Maya Patel', 'maya.patel@example.com', NULL, 'Requested bulk order shipping quote.', 'converted'),
  (3, 3, 3, 'Priya Sharma', 'priya.sharma@example.com', '+1-555-0198', 'Interested in 3 BHK Grand floor plan brochure and Saturday 11 AM site visit.', 'qualified')
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`);

-- 9. Seeded Unanswered Questions
INSERT INTO `unanswered_questions` (`id`, `chatbot_id`, `conversation_id`, `question`, `normalized_question`, `occurrence_count`, `status`)
VALUES
  (1, 1, 1, 'Do you offer student or military discounts?', 'do you offer student or military discounts', 11, 'pending'),
  (2, 2, 2, 'Can we pay via annual wire transfer?', 'can we pay via annual wire transfer', 7, 'pending'),
  (3, 1, NULL, 'Do you ship to Hawaii and Alaska?', 'do you ship to hawaii and alaska', 5, 'pending'),
  (4, 3, 3, 'Are pets allowed in Skyline Heights apartments?', 'are pets allowed in skyline heights apartments', 4, 'pending')
ON DUPLICATE KEY UPDATE `occurrence_count` = VALUES(`occurrence_count`);

-- 10. Seeded Knowledge Base Entry for Real Estate
INSERT INTO `knowledge_entries` (`id`, `chatbot_id`, `title`, `content`, `status`)
VALUES
  (1, 3, 'Skyline Heights Brochure & RERA Highlights', 'RERA Reg #SKY-2026-0091. 28-storey twin residential towers overlooking Waterfront Park with IGBC Gold green building certification, rainwater harvesting, and solar common lighting.', 'active')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);
