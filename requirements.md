Laravel Full■Stack Developer Trial Task
This trial task is designed to evaluate real-world Laravel backend and API engineering skills,
including database design, validation, business logic, concurrency handling, and clean architecture.
■ Time Limit: 1 hour 30 minutes ■ Important Rules: • Do NOT copy from templates or existing
booking systems • Do NOT use AI-generated code • Write original logic • Clean structure and
reasoning are part of the evaluation
A) Database Design
Create migrations and models for:
1 Listings table with pricing, guest limits, and fees
2 Unavailable dates table with unique date constraints
3 Price override table for special dates
4 Booking holds table with expiration and status
5 Seed database with test data (2 listings, blocked dates, overrides)
B) Quote Calculation Logic
1 Validate guest limits and minimum nights
2 Reject unavailable dates
3 Detect UAE weekend (Friday & Saturday) pricing
4 Apply date-specific overrides
5 Return nightly breakdown and total pricing
6 Include cleaning fee and deposit display
C) API Endpoints
1 GET quote endpoint returning pricing breakdown
2 POST hold endpoint with transaction protection
3 Prevent overlapping holds
4 POST confirm endpoint validating expiration
D) Concurrency Protection (Required)
1 Use database transactions with locking
2 OR cache locking strategy
3 Must explain chosen approach in README
E) Code Quality Requirements
1 Use Laravel Form Requests for validation
2 Service classes for business logic
3 API Resource formatting
4 At least 2 feature tests
5 Readable and modular structure
Deliverables
1 Working Laravel project
2 README with setup steps
3 Example API requests
4 Concurrency explanation
5 Passing tests