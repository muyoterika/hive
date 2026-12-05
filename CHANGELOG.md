# Changelog

All notable features, fixes, and architectural updates for **Hive** are documented in this file.

## [Unreleased]
* 3D Map for Building/Location filter.
* Number of current occupants in listing (as bee icons/characters).
* Settings for inputting number of occupants in Keeper's side.

---

## [5.2.0] - 2026-12-04

### Added
- **Password Confirmation & Real-Time Match Validation (`Signup.jsx`, `ForgotPasswordModal.jsx`):** Added a **Confirm Password** field (`confirm_password`) with visibility eye toggle and live `"Passwords do not match."` validation inside **Create a Hive Account**, alongside **Confirm New Password** (8-character minimum and match validation) in **Step 3 (`Reset`)** of the **Password Recovery** modal.
- **Warm Cream & Amber Honeycomb Page Utility (`index.css`, `AuthLayout.jsx`, `FindABeestie.jsx`):** Added the `.bg-honeycomb` utility class (`#fff6de` warm cream with seamless `56px × 97px` golden-amber hexagonal lattice) and applied it to the **Create a Hive Account** outer wrapper and the Beestie **Create Profile** setup view.
- **Real-Time Unread Message Indicators (`MessagesProvider.jsx`, `messages.js`, `Navbar.jsx`, `ConversationList.jsx`, `Messages.jsx`, `conversationHelpers.js`, `mockApi.js`, `main.jsx`):** Added a shared `MessagesProvider` context tracking `hasUnreadMessages` and `unreadCount` across the app, refreshing on route changes, window `focus`, and `storage` events with `sessionStorage` read-state persistence and `markConversationRead` hooks. Rendered a pulsing red notification dot (`bg-red-500 ring-2 ring-white`) on the **Messages** button in both desktop and mobile navigation menus and on individual unread conversation avatars, clearing automatically once unread threads are opened or viewed.

### Changed
- **2-Column Registration Layout, Centered Submission Stack & Sticky Footer (`Signup.jsx`, `AuthLayout.jsx`, `AuthInput.jsx`, `TurnstileWidget.jsx`):** Refactored **Create a Hive Account** into a balanced 2-column scrollable card (`max-w-2xl lg:max-w-3xl`, `grid-cols-1 sm:grid-cols-2`, `overflow-x-clip`) over the `.bg-honeycomb` backdrop—grouped logically into full-width `Account Type` (`sm:col-span-2`), **Personal Info** (`First Name | Last Name`, `Sex | Contact Number (+63)`), **Account Info** (`Username | Email Address`, `Password | Confirm Password`), and **Seeker Verification** / 2-column **Keeper Verification** (`Valid ID Type` + `Upload Valid ID` with `Maximum file size: 5MB.` moved to the Keeper subtitle and `Upload PNG, JPG, JPEG, or PDF` button copy to avoid truncation, plus `Reminder:`) sections—followed by a centered vertical submission stack (**Terms & Conditions** checkbox → **Cloudflare Turnstile**) and a sticky bottom footer bar (`sticky bottom-0 z-10 bg-white/95 backdrop-blur-sm`) housing **Create Account →** and `"Already have an account? Log in here"`.
- **Page Header & Typography Standardization (`PageHeader.jsx`, `FindABeestie.jsx`, `PostRoom.jsx`, `MyListings.jsx`, `HivesHub.jsx`, `EditListing.jsx`, `RoomDetails.jsx`, `BeeCursor.jsx`):** Standardized top header banners across **Find a Beestie!**, **Post a Room**, and **My Property Listings** (plus companion hub headers) onto the shared `.hive-hex-header-band` hexagonal lattice background with unified `Barlow` heading scale, `Manrope` subtitle styling, consistent horizontal spacing, and clean `BeeCursor` alignment without edge clipping.
- **Beestie Finder Sidebar Navigation (`ConversationList.jsx`, `ChatPanel.jsx`, `Messages.jsx`):** Moved the **← Beestie Finder** link out of the right-hand chat thread header into the top of the left `Conversations` sidebar panel above `Conversations (...)`, styled with a left-pointing arrow (`ArrowLeft`) and the same flat matte amber fill (`bg-[#E59312]`, `rounded-xl`, `hover:bg-[#F4B315]`) used by the chat **Send** button.
- **Create Profile Backdrop & Avatar Header Scale (`FindABeestie.jsx`, `AvatarPicker.jsx`, `BeestieProfileForm.jsx`):** Restored the `.bg-honeycomb` backdrop behind the **Create Profile** setup view with crisp `border-[#E5A93C]/55` contrast on the `#FFFCF5` setup card, increased the **"Choose Your Beestie Avatar *"** heading (`text-2xl sm:text-3xl font-bold`) and helper subtitle (`text-base text-stone-600`) inside `AvatarPicker.jsx`, and changed the left-column avatar panel from `justify-center` to `justify-start` in `BeestieProfileForm.jsx` to remove excess top whitespace.

### Fixed
- **Cloudflare Turnstile & Vercel Production Build (`TurnstileWidget.jsx`, `turnstile_verify.php`, `env_config.php`, `.env.example`, `Navbar.jsx`, `vercel.json`):** Updated `TurnstileWidget.jsx` to resolve `import.meta.env.VITE_TURNSTILE_SITE_KEY` (with fallback `'0x4AAAAAAGexE2adDHwBBf8H'`), aligned server-side Turnstile verification/environment handling (`turnstile_verify.php`, `env_config.php`, `.env.example`) alongside `vercel.json` routing, and fixed the case-sensitive `../assets/hive-logo.PNG` import in `Navbar.jsx` for Linux/Vercel Vite builds.

### Removed
- **Unverified Keeper Dev Switcher Option (`mockUsers.js`, `SessionProvider.jsx`, `DevRoleSwitcher.jsx`):** Removed the `"Keeper (Lessor, unverified)"` test preset from `MOCK_USER_OPTIONS` inside the bottom `DevRoleSwitcher` test bar while keeping the remaining quick-role presets (`Seeker`, `Seeker (not verified yet)`, `Keeper (Lessor only)`, `Keeper (has Sharer listing)`) and all real Keeper verification logic and status badges intact.

---

## [5.1.0] - 2026-12-04

### Added
- **Unified Bottom-Right "Ask BuzzBot" Drawer & Role-Aware Prompts (`BuzzBotWidget.jsx`, `chatbot_widget.php`, `chatbot_api.php`):** Replaced legacy floating circle popups and rotated side tabs with one consistent bottom-right golden-amber `"Ask BuzzBot"` oblong pill trigger (`bottom: 20px; right: 20px`) that expands a full-height (`calc(100vh - navbar)`), page-fit flex-column drawer across every authenticated React route and PHP page. Enhanced `chatbot_api.php` and widget greetings to read active session role (`Seeker`, `Sharer`, `Keeper`, `Admin`, or `Guest`) and verification status cleanly to tailor tips and one-click starter prompt chips while keeping BuzzBot's consistent persona.
- **White Hexagonal Header Band (`index.css`, `MyListings.jsx`, `my_listings.php`):** Added `.hive-hex-header-band` / `.listings-header-band` (`#FFFFFF` background with subtle golden hexagonal lattice SVG pattern and crisp bottom divider) framing `"My Property Listings"`, its subtitle, and the right-aligned `"+ Post a New Room"` oblong pill button.
- **Login Card Visual Accents & Helper Dialog (`login.php`, `AuthLayout.jsx`):** Added a seamless 3-row golden-amber 3D honeycomb hexagon top banner paired with a hanging left beehive illustration, a glossy `honeydrip.svg` top drip accent across the `"Log in to Hive"` card, password visibility eye toggles, and a `"Forgot password?"` help modal in `login.php`.

### Changed
- **Login / Authentication Redesign (`login.php`, `AuthLayout.jsx`, `Login.jsx`, `AuthInput.jsx`):** Converted the Login page onto a clean `#FFFFFF` canvas locked to a single non-scrollable desktop viewport (`height: 100vh; overflow: hidden`), centered a `1.1fr 0.9fr` split layout featuring the left hero showcase (`"BEE-Long."` tagline, `HIVE` wordmark + mascot, PUP dormitory skyline, and two-row 5-badge trust bar) alongside the honey-drip `"Log in to Hive"` card with `#FFFDF7` inputs and oblong pill `"Log in →"` button above the centered site footer.
- **Post a Room 3-Column Non-Scrolling Layout (`PostRoom.jsx`, `ListingForm.jsx`, `PhotoUploader.jsx`, `post_listing.php`):** Refactored the form into a full-width 3-column desktop grid (`1fr 1.25fr 1fr`) beneath a flush-left `"Post a Room"` `#FFF0CF` header strip. Split Column 1 into two separate `#FFFDF7` card containers (**1. Property Location** above **2. Additional Inclusions & House Rules**), renumbered the center column to **3. Listing Details & Pricing**, stretched **4. Room Photos** (`fillHeight` dropzone + scrollable previews) on the right, and padded bottom-right `"Publish Listing"` clearance away from the `"Ask BuzzBot"` pill.
- **My Property Listings Cards & Full-Bleed Shell (`MyListings.jsx`, `MyListingCard.jsx`, `MyListingCardSkeleton.jsx`, `my_listings.php`, `Navbar.jsx`, `AppLayout.jsx`):** Aligned top navbar branding flush left (`lg:px-6`), mounted full-bleed scrollable listing layout on `#FFF6DE`, and updated horizontal listing cards (`#FFFDF7`, `1px solid rgba(58, 37, 16, 0.14)`) with full-height left thumbnails (and centered `#FCEEC7` building placeholders), vertically centered listing metadata, and far-right oblong-pill management controls.
- **Account Settings Wide Two-Column Card (`Settings.jsx`, `SettingsSkeleton.jsx`, `settings.php`, `AppLayout.jsx`):** Converted Settings from a tall vertical stack into a centered, non-scrollable desktop horizontal card (`max-width: 1060px; grid-template-columns: 0.9fr 1.2fr`) separating identity/role/verification/read-only fields (left) from editable personal details and side-by-side `"Save Changes"` + `"Log Out"` oblong pill buttons (right), with responsive single-column collapse below `1024px`.
- **Non-Scrollable Messages Shell (`Messages.jsx`, `chat.php`, `AppLayout.jsx`):** Locked `/messages` and `chat.php` to viewport height (`overflow: hidden`) with bottom clearance so only the conversation sidebar and active message feed scroll internally.
- **Standardized BuzzBot Inclusion Across All PHP Pages (`post_listing.php`, `settings.php`, `chat.php`, `my_listings.php`):** Wrapped page workspaces in full-height flex rows and embedded `chatbot_widget.php` uniformly across all authenticated PHP screens alongside `hives_hub.php`, `beestie.php`, and `room_details.php`, while centralizing React BuzzBot rendering inside `AppLayout.jsx`.

### Fixed
- **Initial Bee Cursor Position (`index.css`):** Anchored `.bee-custom-cursor` default coordinates offscreen (`left: -9999px; top: -9999px;`) until pointer movement so the custom bee icon never clips at the top-left corner on page load.

## [5.0.0] - 2026-12-03

### Added
- **Unified Top Navigation Bar (`navbar.php`, `Navbar.jsx`):** Built a shared dark `#2A1A0E` top bar across PHP and React views featuring left-aligned HIVE mascot branding, centered `#FFF6DE` oblong pill navigation track, verification status seal icons, profile username/avatar pill, and circular golden Settings button.
- **Action Confirmation Dialogs (`ConfirmDialog.jsx`, `room_details.php`, `beestie.php`):** Implemented native `<dialog>` confirmation modals for **Confirm Inquiry**, **Confirm Review Submission**, **Confirm Listing Report**, and **Confirm Your Beestie Profile**.
- **Loading Skeletons, Error Boundaries & Empty States (`*Skeleton.jsx`, `PageLoader.jsx`, `RouteErrorBoundary.jsx`, `ErrorState.jsx`, `NotFound.jsx`, `LogoutConfirmModal.jsx`):** Added custom animated mascot loader, skeleton placeholders (`HiveCardSkeleton`, `RoomDetailsSkeleton`, `BeestiePageSkeleton`, `MyListingCardSkeleton`, `SettingsSkeleton`), custom animated bee cursor (`BeeCursor.jsx`), and route error recovery.
- **Find a Beestie! Chamfered Hex Nameplate & Avatar Artwork (`MyBeestieCard.jsx`, `AvatarPicker.jsx`, `beestie.php`):** Added custom Beestie preset PNG avatars, a golden-bordered chamfered hex profile plate (`hive-hex-card-frame` / `hive-hex-card-inner`) centered inside a full-width `#FFF0CF` header strip with right-aligned `"Edit My Beestie Profile"` pill and `"You"` badge.

### Changed
- **Hives Hub Full-Bleed Docked Workspace (`HivesHub.jsx`, `HiveFilters.jsx`, `HiveCard.jsx`, `hives_hub.php`):** Converted Hives Hub into an edge-to-edge desktop workspace (`calc(100vh - navbar)`) with a flush left-docked filter sidebar (`#382314` dark sticky header + `#FFF3D0` `"Filter Hives"` sub-bar + independently scrollable inputs + pinned `Apply`/`Reset` actions) and a warm honeycomb-backed scrollable grid of bordered listing cards.
- **Active Beesties Hub Docked Layout & Setup Card (`FindABeestie.jsx`, `BeestieProfileForm.jsx`, `BeestieFilters.jsx`, `BeestieCard.jsx`, `beestie.php`):** Redesigned the Beestie onboarding/edit form into a non-scrolling 2-column horizontal setup card, docked the `"Find a Beestie!"` / `"Filter Beesties"` left sidebar flush against the viewport edges with sticky bottom controls clear of the dev switcher, and scaled roommate card tiles cleanly beneath `"Showing N active roommates"`.
- **Room Details 3-Column Non-Scrolling Hub (`RoomDetails.jsx`, `KeeperActionCard.jsx`, `ListingDetailsCard.jsx`, `ReviewsSection.jsx`, `room_details.php`):** Added a pinned `"Dorm Details"` sub-header with `"← Back to Hives Hub"` pill and split the workspace into a sticky compact left gallery card, independently scrolling center details/reviews feed, and sticky right pricing/inquiry/report panel.
- **Database & Local Environment Parity (`db_connect.php`):** Configured local port fallback support (`3307` / `3306`) and asset path alignment across PHP and Vite views.

---

## [4.1.0] - 2026-11-30

### Added
- **Terms & Conditions and Data Privacy Policy (`terms.php`, `register.php`):** Added a public legal and RA 10173 (Philippine Data Privacy Act) compliance page covering COR/ID verification, Cloudflare R2 document storage, Brevo SMTP notifications, BuzzBot AI data handling, and data subject rights. Enforced clickwrap agreement (`accept_terms`) during registration with database audit tracking (`terms_accepted_at`, `terms_version`).
- **Real-Time Unread Message Badge & Sound Notifier (`chat_notifier.php`, `chat.php`):** Built a reusable Discord-style red unread badge (`1`–`9`, `9+`) on the navigation **Messages** link with browser tab title counters and audio alerts for incoming Beestie and listing inquiry messages.
- **Dismissible Verification Reminder Banner (`hives_hub.php`):** Added a role-aware COR/ID verification status banner above the hub listings grid with session-persistent dismissal (`×`) so unverified Seekers and Keepers have clear visibility into locked features.
- **Chat Community Guidelines & Anti-Profanity Notice (`chat.php`):** Added a pinned safety and conduct reminder at the start of all Beestie and listing inquiry conversations, paired with welcome prompts for empty threads.
- **Sharer Keeper Access to Beestie Finder (`beestie_access.php`, `beestie.php`, `hives_hub.php`):** Enabled Keepers with at least one active `'Sharer'` listing to create public Beestie profiles, browse/filter roommates, and initiate direct Beestie chats, complete with a `Has Sharer Room` badge and direct listing link.

### Fixed
- **Registration Sex Enum Mismatch & Checkbox Styling (`register.php`):** Fixed the `Non-binary/Other` `<option>` value to match the updated `user.sex` database `ENUM` and scoped CSS width rules so the terms checkbox renders at standard size.

## [4.0.0] - 2026-11-30

### Added
- **Beestie Roommate Finder & Onboarding Flow (`beestie.php`):** Implemented a two-step Seeker-only roommate matching module (`user_code = 1`) featuring a mandatory public profile setup screen with a Netflix-style preset avatar picker (`avatar_id`), monthly budget share range (`budget_min` / `budget_max`), preferred roommate sex (`Any`, `Male`, `Female`, `Non-binary/Other`), bio description, and visibility toggle before entering the Active Roommate Seekers Hub.
- **Bidirectional Roommate Filtering (`beestie.php`):** Added directory search and filtering by overlapping budget ranges, roommate sex, ID verification status, keyword search, and mutual sex preference compatibility (`mutual_only`).
- **Direct Beestie Messaging Integration (`beestie.php`, `chat.php`):** Added a `start_beestie_chat` handler that creates or reuses direct `chat_thread` conversations (`listing_id IS NULL`) between Seekers without exposing personal email addresses or contact numbers, complete with Beestie preset avatar badges and offline Brevo email notifications (`Beestie Roommate Match`).

### Changed
- **Finalized Standardized Sta. Mesa Location Whitelist (`post_listing.php`, `my_listings.php`, `hives_hub.php`):** Updated the 7-location whitelist across listing creation, editing, and hub search filters to `El Pueblo Condominium`, `Futura Centro`, `Silk Residences`, `Covent Garden`, `Maui Oasis` (`type_id = 2`), and `Anonas Street`, `Teresa Street` (`type_id = 1`), with automatic housing type locking and address preview.
- **Inclusive Gender Options (`user`, `roommate_profile`, `beestie.php`):** Updated `user.sex` and `roommate_profile.preferred_sex` `ENUM` columns and UI dropdowns to use `Non-binary/Other` in place of `Prefer not to say`.
- **Database Schema Updates (`roommate_profile`, `chat_thread`, `property`):** Added `avatar_id` to `roommate_profile`, updated `chat_thread.listing_id` to allow `NULL` for direct Seeker-to-Seeker roommate chats, and aligned `property.name` `ENUM` values with the finalized 7 locations.

## [3.1.0] - 2026-11-30

### Added
- **BuzzBot Clickable Room Recommendations (`chatbot_widget.php`):** Added a strictly whitelisted Markdown link parser (`formatBotText()`) and `.buzzbot-link` styling to safely render internal `[View Room](room_details.php?id=...)` and `[Hives Hub](hives_hub.php)` links directly inside chat responses.
- **Standardized Property Location Whitelist (`post_listing.php`):** Replaced free-text property and address inputs with a grouped dropdown restricted to 5 condominiums (`El Pueblo Condominium`, `Teresa Condominium`, `Silk Residences`, `Covent Garden`, `Maui Oasis`) and 2 streets (`Teresa Street`, `Pureza Street`), with automatic address preview and auto-assigned housing type (`1 = Apartment`, `2 = Condominium`).
- **Database `ENUM` Location Constraint (`property`):** Converted `property.name` from `VARCHAR(100)` to a strict 7-value `ENUM` matching the standardized Sta. Mesa locations.

### Changed
- **BuzzBot Catalog Query Alignment (`chatbot_api.php`):** Updated the live listing SQL query to join `property` (`p.name`, `p.address`) and `housing_type` (`ht.housing_name`) via `LEFT JOIN`, matched schema column names (`l.no_tenant`, `l.purpose`, `l.furnish`, `l.assoc_dues`, utility inclusion flags), filtered for active verified Keepers (`u.account_status = 'Active'`), and prioritized featured listings.
- **Property Deduplication & Form Hardening (`post_listing.php`):** Updated listing submission to reuse existing `(name, type_id)` records in `property` instead of inserting duplicate rows, added server-side whitelist validation for `purpose` and `furnish` ENUMs, cast dynamic HTML attribute IDs with `(int)`, and preserved form state on validation errors.

### Fixed
- **BuzzBot JSON Parse & Silent SQL Failure (`chatbot_api.php`):** Resolved column mismatch errors (`p.property_name`, `l.housing_type`, `l.available_slots`) that triggered HTML PHP notices and `JSON.parse` errors in the chat widget, wrapping the catalog query in a `try / catch (Throwable $e)` block to guarantee valid JSON responses.

## [3.0.0] - 2026-11-30

### Added
- **Real-Time In-App Messaging (`chat.php`):** Built a two-pane conversation hub connecting verified PUP Seekers and Keepers per listing, featuring 3-second AJAX polling, live "Sent" / "Seen" read receipts (`is_read`), and sidebar unread message counters.
- **Brevo SMTP Offline Email Notifications (`mailer.php`):** Integrated PHPMailer with Brevo SMTP (`smtp-relay.brevo.com`) to send HTML email alerts with deep links (`APP_BASE_URL`) when a recipient is offline for more than 2 minutes, enforced with a 15-minute notification cooldown (`last_notified_at`) per thread.
- **User Online Activity Tracking:** Added automatic `last_active_at` timestamp updates across `chat.php`, `hives_hub.php`, `room_details.php`, and `my_listings.php` to accurately detect online vs. offline users.
- **Keeper Listing Photo Management (`my_listings.php` & `r2_storage.php`):** Added multi-photo uploading (`uploadToR2()`), permanent object deletion (`deleteFromR2()`), and primary cover photo selection inside the listing edit panel.
- **Secrets Configuration Template (`config_secrets.example.php`):** Added a safe placeholder template documenting required constants for Cloudflare R2, Google Gemini AI, and Brevo SMTP credentials.

### Fixed
- **Timezone Synchronization (`db_connect.php`):** Configured `date_default_timezone_set('Asia/Manila')` so PHP offline-threshold checks align with MySQL `NOW()` timestamps.
- **Chat Thread Authorization Query (`chat.php`):** Fixed SQL column comma formatting in `getAuthorizedThread()` when joining recipient email and `last_active_at` metadata.

## [v2.0.0] - 2026-11-30
### Added
* **BuzzBot AI Assistant Integration (`hives_hub.php`, `room_details.php`):** Embedded the floating `chatbot_widget.php` component across the main browsing hub and listing detail pages so guests and verified users can ask platform usage questions without leaving the page.

### Changed
* **Gemini Model Upgrade (`chatbot_api.php`):** Replaced the retired `gemini-2.0-flash` endpoint (shut down June 1, 2026, which caused `404 Model Not Found` errors) with `gemini-3.5-flash-lite`.
* **Expanded Response Token Budget (`chatbot_api.php`):** Increased `maxOutputTokens` from `500` to `1500` to prevent truncated or empty responses on multi-step guidance queries.

### Fixed
* **Chat Form Submission & Regex Compatibility (`chatbot_widget.php`):** Replaced the lookbehind italic regex in `formatBotText()` with a cross-browser compatible pattern and consolidated Enter-key submission handling to prevent full-page reloads when sending messages.

## [v1.1.2] - 2026-11-29
### Changed
* **Property Listing Photo Uploads (`post_listing.php`):** Migrated multi-photo room uploads from local disk storage (`uploads/listings/`) to Cloudflare R2 under the `listings/` prefix, with binary `finfo_file()` MIME type checks (`image/jpeg`, `image/png`, `image/webp`) and automated `deleteFromR2()` rollback cleanup if a database transaction fails.
* **Tenant Review Proof Uploads (`room_details.php`):** Migrated tenancy proof attachments (`proof_photo`) from `uploads/review_proofs/` to Cloudflare R2 under the `review_proofs/` prefix with binary MIME verification and rollback cleanup.
* **Presigned Listing Photo Rendering (`hives_hub.php`, `room_details.php`, `my_listings.php`):** Wrapped all listing cover images and room gallery photos in 60-minute `getR2SignedUrl()` links while preserving backward compatibility for legacy local `uploads/` files.

## [v1.1.1] - 2026-11-29
### Added
* **Cloudflare R2 Storage Helper (`r2_storage.php`):** Built a centralized S3-compatible storage layer (`getR2Client`, `uploadToR2`, `getR2SignedUrl`, `deleteFromR2`) supporting private bucket uploads, 15-minute temporary presigned view URLs, automated object deletion, and backward compatibility with legacy local `uploads/` paths.
* **Binary MIME Type Verification:** Added `finfo_file()` signature inspection in `register.php` and `settings.php` to verify uploaded JPG, PNG, and PDF documents prior to cloud upload.

### Changed
* **Registration & Account Settings Uploads (`register.php`, `settings.php`):** Migrated Seeker PUP COR and Keeper valid ID uploads/re-uploads from local XAMPP disk storage (`uploads/ids/`) to the private Cloudflare R2 `hive-uploads` bucket, and wrapped user document preview links in `getR2SignedUrl()`.* **Admin Moderation & Cleanup (`admin_dashboard.php`):** Wrapped pending verification document links (`id_document_url`) and review proof links (`proof_document_url`) in temporary 15-minute presigned R2 URLs, and added automated `deleteFromR2()` cleanup when rejecting submitted documents or rolling back failed database writes.

## [v1.1.0] - 2026-11-29
### Added 
* **Dependency Management (Composer):** Initialized `composer.json` and `composer.lock` and installed `aws/aws-sdk-php` in preparation for Cloudflare R2 object storage integration.* **Cloudflare R2 Secret Template:** Added placeholder R2 configuration constants (`R2_ACCOUNT_ID`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET_NAME`, `R2_ENDPOINT`) to `config_secrets.example.php`.

### Changed
* **Git Ignore Rules (`.gitignore`):** Excluded `vendor/`, `node_modules/`, and `config_secrets.php` from version control to keep third-party packages and local API credentials out of the repository.

## [v1.0.0] - 2026-11-28 (Baseline Snapshot)
### Added
* **Authentication & Bot Protection:** Built `login.php`, `register.php`, and `turnstile_verify.php` integrating Cloudflare Turnstile siteverify via native PHP `cURL`.
* **Secrets Management:** Added `config_secrets.example.php` and updated `.gitignore` to keep local API keys (`config_secrets.php`) out of version control.
* **Admin Moderation Dashboard (`admin_dashboard.php`):**
  * Dashboard overview metrics (Active Users, Pending Verifications, Available Listings, Pending Reports).
  * Verification queue for approving or rejecting Seeker PUP CORs and Keeper Valid IDs.
  * Tenant review proof verification queue (`Verified` vs. `Unverified` badges).
  * Listing fraud report resolution (`Confirmed Fraud` auto-takedown and Keeper ban vs. `Dismissed`).
  * User account status controls (`Active`, `Suspended`, `Banned`).
* **Account Settings & Document Re-Upload (`settings.php`):**
  * Added profile editing (`first_name`, `last_name`, `contact_no`, `sex`).
  * Added role and document verification status badges (`Verified`, `Pending Review`, `Rejected`).
  * Added file re-upload form (`JPG`, `PNG`, `PDF` up to 5MB) for rejected Seekers and Keepers that cleans up old files and re-queues accounts for Admin review.

### Fixed
* Enabled `extension=zip` in XAMPP `php.ini` so Composer can extract archive distributions locally.
* Synchronized rejected document detection between `admin_dashboard.php` (`is_id_verified = 0`, `id_document_url = NULL`) and `settings.php` so rejected users immediately see the re-upload form instead of a stuck pending status.
* Configured Windows XAMPP Apache environment path so PHP `cURL` loads reliably for Cloudflare Turnstile verification.